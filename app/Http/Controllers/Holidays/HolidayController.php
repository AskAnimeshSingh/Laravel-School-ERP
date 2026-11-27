<?php

namespace App\Http\Controllers\Holidays;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\Holidays\HolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(Request $request, HolidayService $holidays): View
    {
        $month = $request->integer('month') ?: (int) now()->format('n');
        $year = $request->integer('year') ?: (int) now()->format('Y');

        $list = $holidays->listForSession(null, $month, $year);

        $grouped = $list->groupBy(fn (Holiday $h) => $h->holiday_date->format('F Y'));

        return view('holidays.index', [
            'grouped' => $grouped,
            'month' => $month,
            'year' => $year,
            'canManage' => $request->user()->hasPermission('holidays.manage'),
        ]);
    }

    public function create(): View
    {
        return view('holidays.create');
    }

    public function store(Request $request, HolidayService $holidays): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('holidays.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_hi' => ['nullable', 'string', 'max:200'],
            'holiday_date' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:holiday_date'],
            'type' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
        ]);

        $holidays->create($data, $request->user());

        return redirect()->route('holidays.index')->with('success', 'Holiday added.');
    }

    public function edit(Holiday $holiday): View
    {
        abort_unless($holiday->is_active, 404);

        return view('holidays.edit', compact('holiday'));
    }

    public function update(Request $request, Holiday $holiday, HolidayService $holidays): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('holidays.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_hi' => ['nullable', 'string', 'max:200'],
            'holiday_date' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:holiday_date'],
            'type' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
        ]);

        $holidays->update($holiday, $data);

        return redirect()->route('holidays.index')->with('success', 'Holiday updated.');
    }

    public function destroy(Holiday $holiday, HolidayService $holidays): RedirectResponse
    {
        abort_unless(request()->user()->hasPermission('holidays.manage'), 403);

        $holidays->deactivate($holiday);

        return redirect()->route('holidays.index')->with('success', 'Holiday removed.');
    }
}
