<?php

namespace App\Http\Controllers;

use App\Services\SitemapGeneratorService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(SitemapGeneratorService $sitemapGenerator): Response
    {
        return response($sitemapGenerator->generateXml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
