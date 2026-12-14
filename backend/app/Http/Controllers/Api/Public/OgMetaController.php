<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Services\OgMetaService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OgMetaController extends Controller
{
    public function __invoke(Request $request, OgMetaService $ogMetaService): Response
    {
        $html = $ogMetaService->renderHtml(
            (string) $request->query('path', '/'),
            $request->getSchemeAndHttpHost()
        );

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
