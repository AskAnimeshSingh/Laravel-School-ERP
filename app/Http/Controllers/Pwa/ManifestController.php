<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $base = rtrim(url('/'), '/');

        return response()->json([
            'name' => 'MAPMV School ERP',
            'short_name' => 'MAPMV',
            'description' => 'School ERP for teachers and staff',
            'start_url' => $base.'/dashboard',
            'scope' => $base.'/',
            'display' => 'standalone',
            'theme_color' => '#0b3d2e',
            'background_color' => '#eef3f0',
            'icons' => [
                [
                    'src' => asset('icons/icon-192.svg'),
                    'sizes' => '192x192',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('icons/icon-512.svg'),
                    'sizes' => '512x512',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
