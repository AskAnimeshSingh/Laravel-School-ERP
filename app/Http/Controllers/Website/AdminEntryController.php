<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminEntryController extends Controller
{
    /**
     * /admin opens the ERP: the dashboard when signed in, otherwise the login page.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return $request->user()
            ? redirect()->route('dashboard')
            : redirect()->route('login');
    }
}
