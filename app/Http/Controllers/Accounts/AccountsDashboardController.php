<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountsDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('accounts.index', [
            'canRefunds' => $user->hasPermission('fees.refund.request') || $user->isManagement(),
            'canReimburse' => $user->hasPermission('accounts.reimburse.request') || $user->isManagement(),
            'canPurchase' => $user->hasPermission('accounts.purchase.request') || $user->isManagement(),
            'canExpense' => $user->hasPermission('accounts.expense.manage') || $user->isManagement(),
        ]);
    }
}
