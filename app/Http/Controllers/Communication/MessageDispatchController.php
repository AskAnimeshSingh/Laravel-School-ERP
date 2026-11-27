<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\MessageDispatch;
use App\Services\Communication\MessageDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageDispatchController extends Controller
{
    public function index(Request $request, MessageDispatchService $dispatches): View
    {
        $status = $request->string('status')->toString();

        $query = MessageDispatch::query()->orderByDesc('created_at');

        if ($status !== '') {
            $query->where('status', $status);
        } elseif ($request->boolean('failed_only')) {
            $query->where('status', MessageDispatch::STATUS_FAILED);
        }

        return view('communication.dispatches.index', [
            'dispatches' => $query->paginate(30)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(MessageDispatch $dispatch): View
    {
        return view('communication.dispatches.show', ['dispatch' => $dispatch]);
    }

    public function retry(Request $request, MessageDispatch $dispatch, MessageDispatchService $service): RedirectResponse
    {
        if ($dispatch->status !== MessageDispatch::STATUS_FAILED) {
            return back()->with('error', 'Only failed dispatches can be retried.');
        }

        $service->retryFailed($dispatch, $request->user());

        return back()->with('success', 'Dispatch retry attempted.');
    }
}
