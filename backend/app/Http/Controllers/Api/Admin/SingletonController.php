<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSingletonSettingRequest;
use App\Models\AboutPage;
use App\Models\ContactSetting;
use App\Models\DonationSetting;
use App\Models\FooterSetting;
use App\Models\SiteSetting;
use App\Services\AuditLogger;
use App\Services\PublicContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SingletonController extends Controller
{
    private const ADMIN_CACHE_TTL = 3600;

    private const AUDITED_TYPES = ['donation-settings', 'site-settings'];

    /** @var array<string, class-string> */
    protected array $typeModelMap = [
        'site-settings' => SiteSetting::class,
        'about' => AboutPage::class,
        'donation-settings' => DonationSetting::class,
        'contact-settings' => ContactSetting::class,
        'footer-settings' => FooterSetting::class,
    ];

    public function show(Request $request, string $type): JsonResponse
    {
        if (! isset($this->typeModelMap[$type])) {
            return $this->invalidTypeResponse();
        }

        try {
            $modelClass = $this->typeModelMap[$type];
            $cacheKey = "admin.settings.{$type}";

            $data = Cache::remember($cacheKey, self::ADMIN_CACHE_TTL, fn () => $modelClass::first() ?? $modelClass::create([]));

            return response()->json($data, 200);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Terjadi kesalahan saat mengambil data.'], 500);
        }
    }

    public function update(UpdateSingletonSettingRequest $request, string $type, PublicContentCache $cache): JsonResponse
    {
        if (! isset($this->typeModelMap[$type])) {
            return $this->invalidTypeResponse();
        }

        $validated = $request->validated();

        try {
            $modelClass = $this->typeModelMap[$type];
            $existing = $modelClass::first();
            $oldValues = $existing?->only(array_keys($validated));

            if ($existing !== null) {
                $existing->update($validated);
                $data = $existing;
            } else {
                $data = $modelClass::create($validated);
            }

            if (in_array($type, self::AUDITED_TYPES, true)) {
                AuditLogger::record(
                    action: "{$type}.updated",
                    auditableType: $data->getTable(),
                    auditableId: $data->getKey(),
                    oldValues: $oldValues,
                    newValues: $data->only(array_keys($validated)),
                    request: $request
                );
            }

            Cache::forget("admin.settings.{$type}");
            $cache->flushLayout();
            $cache->flushHome();

            return response()->json($data, 200);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Terjadi kesalahan saat memperbarui data.'], 500);
        }
    }

    private function invalidTypeResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Tipe setting tidak valid',
            'valid_types' => array_keys($this->typeModelMap),
        ], 422);
    }
}
