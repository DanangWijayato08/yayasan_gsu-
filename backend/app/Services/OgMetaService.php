<?php

namespace App\Services;

use App\Models\Program;
use App\Models\SiteSetting;
use Illuminate\Support\Str;

class OgMetaService
{
    public function renderHtml(string $rawPath, string $fallbackBaseUrl): string
    {
        $path = '/'.ltrim($rawPath, '/');
        $baseUrl = rtrim((string) config('app.url', $fallbackBaseUrl), '/');
        $site = SiteSetting::first();

        $siteName = $site?->site_name ?: 'Yayasan Gerakan Sedekah Umat (GSU)';
        $title = $site?->meta_title ?: "{$siteName} - Menghubungkan Kebaikan";
        $description = $site?->meta_description ?: 'Yayasan Gerakan Sedekah Umat. Menghubungkan kebaikan, memberdayakan masyarakat, membangun masa depan bersama.';
        $image = $this->absoluteUrl($site?->logo ?: '/logo.svg', $baseUrl);
        $url = $baseUrl.($path === '/' ? '/' : $path);

        if (preg_match('#^/program/([^/?]+)#', $path, $matches)) {
            $slug = rawurldecode($matches[1]);
            $program = Program::where('slug', $slug)->where('is_active', true)->first();

            if ($program !== null) {
                $title = "{$program->title} - {$siteName}";
                $rawDesc = $program->short_description ?: $program->description;
                $description = Str::limit(trim(strip_tags((string) $rawDesc)), 160);
                if (! empty($program->image)) {
                    $image = $this->absoluteUrl($program->image, $baseUrl);
                }
                $url = "{$baseUrl}/program/".rawurlencode($program->slug);
            }
        }

        $safeTitle = e($title);
        $safeDesc = e($description);
        $safeImage = e($image);
        $safeUrl = e($url);
        $safeSiteName = e($siteName);

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>{$safeTitle}</title>
  <meta name="description" content="{$safeDesc}" />
  <meta property="og:type" content="website" />
  <meta property="og:locale" content="id_ID" />
  <meta property="og:site_name" content="{$safeSiteName}" />
  <meta property="og:title" content="{$safeTitle}" />
  <meta property="og:description" content="{$safeDesc}" />
  <meta property="og:image" content="{$safeImage}" />
  <meta property="og:url" content="{$safeUrl}" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{$safeTitle}" />
  <meta name="twitter:description" content="{$safeDesc}" />
  <meta name="twitter:image" content="{$safeImage}" />
</head>
<body>
  <h1>{$safeTitle}</h1>
  <p>{$safeDesc}</p>
</body>
</html>
HTML;
    }

    private function absoluteUrl(string $path, string $baseUrl): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $baseUrl.'/'.ltrim($path, '/');
    }
}
