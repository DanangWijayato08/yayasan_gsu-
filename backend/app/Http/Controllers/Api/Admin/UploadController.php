<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UploadFolder;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadImageRequest;
use App\Services\SupabaseStorageService;
use Illuminate\Http\JsonResponse;

class UploadController extends Controller
{
    public function __invoke(UploadImageRequest $request, SupabaseStorageService $storage): JsonResponse
    {
        $validated = $request->validated();

        try {
            $uploaded = $storage->upload(
                $validated['image'],
                $validated['folder'] ?? UploadFolder::Uploads->value
            );

            return response()->json([
                'message' => 'Upload berhasil',
                'bucket' => $uploaded['bucket'],
                'path' => $uploaded['path'],
                'url' => $uploaded['url'],
            ], 201);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Gagal mengunggah file. Silakan coba lagi.',
            ], 422);
        }
    }
}
