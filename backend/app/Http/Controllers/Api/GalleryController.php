<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveGalleryRequest;
use App\Models\Gallery;
use App\Services\PublicContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class GalleryController extends Controller
{
    public function index(): JsonResponse
    {
        $galleries = Cache::remember(
            PublicContentCache::GALLERIES_KEY,
            PublicContentCache::TTL,
            fn (): array => Gallery::where('is_active', true)
                ->orderBy('sort_order')
                ->latest('activity_date')
                ->get()
                ->toArray()
        );

        return response()->json($galleries, 200);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 50);
        $query = Gallery::query();

        if ($search = $request->string('search')->toString()) {
            $likeOp = config('database.default') === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('title', $likeOp, "%{$search}%")
                    ->orWhere('category', $likeOp, "%{$search}%")
                    ->orWhere('description', $likeOp, "%{$search}%");
            });
        }

        if ($category = $request->string('category')->toString()) {
            $query->where('category', $category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        return response()->json($query->orderBy('sort_order')->latest('activity_date')->paginate($perPage), 200);
    }

    public function store(SaveGalleryRequest $request, PublicContentCache $cache): JsonResponse
    {
        $gallery = Gallery::create($request->normalizedData());
        $cache->flushPublicLists();

        return response()->json($gallery, 201);
    }

    public function show(Gallery $gallery): JsonResponse
    {
        return response()->json($gallery, 200);
    }

    public function publicShow(Gallery $gallery): JsonResponse
    {
        abort_unless($gallery->is_active, 404);

        return response()->json($gallery, 200);
    }

    public function update(SaveGalleryRequest $request, Gallery $gallery, PublicContentCache $cache): JsonResponse
    {
        $gallery->update($request->normalizedData());
        $cache->flushPublicLists();

        return response()->json($gallery, 200);
    }

    public function destroy(Gallery $gallery, PublicContentCache $cache): JsonResponse
    {
        $gallery->delete();
        $cache->flushPublicLists();

        return response()->json(['message' => 'Gallery deleted'], 200);
    }
}
