<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SessionSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
        ]);

        $request->session()->put('academic_session_id', (int) $data['academic_session_id']);

        return back()->with('success', 'Academic session switched.');
    }
}
