<?php

namespace App\Services;

use App\Models\Program;
use Illuminate\Support\Facades\Cache;

class SitemapGeneratorService
{
    public const CACHE_KEY = 'public.sitemap';

    public const TTL = 3600;

    public function generateXml(): string
    {
        return Cache::remember(self::CACHE_KEY, self::TTL, function (): string {
            $baseUrl = rtrim((string) config('app.url', 'http://localhost'), '/');

            $staticRoutes = [
                ['loc' => "{$baseUrl}/", 'changefreq' => 'weekly', 'priority' => '1.0'],
                ['loc' => "{$baseUrl}/tentang", 'changefreq' => 'monthly', 'priority' => '0.8'],
                ['loc' => "{$baseUrl}/program", 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => "{$baseUrl}/donasi", 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => "{$baseUrl}/galeri", 'changefreq' => 'weekly', 'priority' => '0.7'],
                ['loc' => "{$baseUrl}/kontak", 'changefreq' => 'monthly', 'priority' => '0.7'],
            ];

            $programs = Program::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['slug', 'updated_at']);

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($staticRoutes as $item) {
                $lines[] = '  <url>';
                $lines[] = '    <loc>'.htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8').'</loc>';
                $lines[] = "    <changefreq>{$item['changefreq']}</changefreq>";
                $lines[] = "    <priority>{$item['priority']}</priority>";
                $lines[] = '  </url>';
            }

            foreach ($programs as $program) {
                $loc = "{$baseUrl}/program/".rawurlencode($program->slug);
                $lastmod = $program->updated_at?->toAtomString() ?? now()->toAtomString();
                $lines[] = '  <url>';
                $lines[] = '    <loc>'.htmlspecialchars($loc, ENT_XML1, 'UTF-8').'</loc>';
                $lines[] = "    <lastmod>{$lastmod}</lastmod>";
                $lines[] = '    <changefreq>weekly</changefreq>';
                $lines[] = '    <priority>0.8</priority>';
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });
    }
}
