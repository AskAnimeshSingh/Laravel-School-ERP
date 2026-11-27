<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Services\Communication\CommunicationService;
use App\Services\SettingsService;
use Illuminate\View\View;

class WhatsAppBridgeController extends Controller
{
    public function show(CommunicationService $communication, SettingsService $settings): View
    {
        return view('communication.whatsapp', [
            'status' => $communication->whatsappBridgeStatus(),
            'enabled' => (bool) $settings->get('whatsapp', 'enabled', false),
            'bridgeUrl' => (string) $settings->get('whatsapp', 'bridge_url', ''),
        ]);
    }
}
