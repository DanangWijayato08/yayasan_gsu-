<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SupabaseStorageService
{
    public function __construct(
        private readonly ImageProcessorService $imageProcessor
    ) {}

    public function upload(UploadedFile $file, string $folder = 'uploads'): array
    {
        $processed = $this->imageProcessor->process($file, $folder);
        $mode = strtolower((string) config('services.storage.mode', 'local'));

        if ($mode === 'supabase') {
            $url = rtrim((string) config('services.supabase.url'), '/');
            $key = (string) config('services.supabase.service_role_key');
            $bucket = (string) config('services.supabase.storage_bucket', 'public-assets');

            if (empty($url) || empty($key)) {
                if (app()->isProduction()) {
                    throw new RuntimeException('Konfigurasi Supabase Storage tidak lengkap saat STORAGE_MODE=supabase.');
                }

                return $this->uploadToLocal($processed, $folder);
            }

            try {
                return $this->uploadToSupabase($processed, $folder, $url, $key, $bucket);
            } catch (\Throwable $e) {
                report($e);

                if (app()->isProduction()) {
                    throw new RuntimeException('Gagal mengunggah aset ke Supabase Storage.', 0, $e);
                }

                return $this->uploadToLocal($processed, $folder);
            }
        }

        return $this->uploadToLocal($processed, $folder);
    }

    /**
     * @param  array{contents: string, extension: string, mime: string}  $processed
     */
    private function uploadToSupabase(array $processed, string $folder, string $url, string $key, string $bucket): array
    {
        $folder = trim($folder, '/');
        $path = ($folder ? $folder.'/' : '').Str::uuid().'.'.$processed['extension'];

        $response = Http::withToken($key)
            ->withHeaders([
                'apikey' => $key,
                'x-upsert' => 'true',
                'Content-Type' => $processed['mime'],
            ])
            ->withBody($processed['contents'], $processed['mime'])
            ->post("{$url}/storage/v1/object/{$bucket}/{$path}");

        if ($response->failed()) {
            throw new RuntimeException($response->json('message') ?: 'Upload ke Supabase Storage gagal.');
        }

        return [
            'bucket' => $bucket,
            'path' => $path,
            'url' => "{$url}/storage/v1/object/public/{$bucket}/{$path}",
        ];
    }

    /**
     * @param  array{contents: string, extension: string, mime: string}  $processed
     */
    private function uploadToLocal(array $processed, string $folder): array
    {
        $folder = trim($folder, '/');
        $filename = Str::uuid().'.'.$processed['extension'];
        $targetDirectory = $folder ?: 'uploads';
        $storedPath = $targetDirectory.'/'.$filename;

        $saved = Storage::disk('public')->put($storedPath, $processed['contents']);

        if (! $saved) {
            throw new RuntimeException('Gagal menyimpan file ke penyimpanan lokal.');
        }

        $baseUrl = request()?->getSchemeAndHttpHost() ?: rtrim((string) config('app.url', 'http://localhost'), '/');
        $url = $baseUrl.'/storage/'.ltrim($storedPath, '/');

        return [
            'bucket' => 'local-public',
            'path' => $storedPath,
            'url' => $url,
        ];
    }
}
