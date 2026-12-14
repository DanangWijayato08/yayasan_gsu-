<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveProgramRequest;
use App\Models\Program;
use App\Services\PublicContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProgramController extends Controller
{
    public function index(): JsonResponse
    {
        $programs = Cache::remember(
            PublicContentCache::PROGRAMS_KEY,
            PublicContentCache::TTL,
            fn (): array => Program::where('is_active', true)->orderBy('sort_order')->latest()->get()->toArray()
        );

        return response()->json($programs, 200);
    }

    public function featured(): JsonResponse
    {
        $programs = Cache::remember(
            'public.programs.featured',
            PublicContentCache::TTL,
            fn (): array => Program::where('is_active', true)
                ->where('is_featured', true)
                ->orderBy('sort_order')
                ->latest()
                ->get()
                ->toArray()
        );

        return response()->json($programs, 200);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 50);
        $query = Program::query();

        if ($search = $request->string('search')->toString()) {
            $likeOp = config('database.default') === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('title', $likeOp, "%{$search}%")
                    ->orWhere('category', $likeOp, "%{$search}%")
                    ->orWhere('short_description', $likeOp, "%{$search}%");
            });
        }

        if ($category = $request->string('category')->toString()) {
            $query->where('category', $category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        return response()->json($query->orderBy('sort_order')->latest()->paginate($perPage), 200);
    }

    public function store(SaveProgramRequest $request, PublicContentCache $cache): JsonResponse
    {
        $program = Program::create($request->validated());
        $this->flushProgramCaches($cache);

        return response()->json($program, 201);
    }

    public function show(Program $program): JsonResponse
    {
        return response()->json($program, 200);
    }

    public function showBySlug(string $slug): JsonResponse
    {
        $program = Program::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return response()->json($program, 200);
    }

    public function update(SaveProgramRequest $request, Program $program, PublicContentCache $cache): JsonResponse
    {
        $program->update($request->validated());
        $this->flushProgramCaches($cache);

        return response()->json($program, 200);
    }

    public function destroy(Program $program, PublicContentCache $cache): JsonResponse
    {
        $program->delete();
        $this->flushProgramCaches($cache);

        return response()->json(['message' => 'Program berhasil dihapus'], 200);
    }

    private function flushProgramCaches(PublicContentCache $cache): void
    {
        $cache->flushPublicLists();
        Cache::forget('public.programs.featured');
    }
}
