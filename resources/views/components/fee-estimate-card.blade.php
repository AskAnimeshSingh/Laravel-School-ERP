@props([
    'estimate' => null,
    'selectableOptional' => false,
    'selectedOptional' => [],
])

@php
    $selectedOptional = collect($selectedOptional)->map(fn ($id) => (int) $id)->all();
@endphp

@if (! $estimate)
    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-600">
        Select class and session to load the parent fee estimate.
    </div>
@elseif (! ($estimate['available'] ?? false))
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        {{ $estimate['message'] ?? 'No published fee plan for this class/session.' }}
        <div class="mt-2">
            <a href="{{ route('fees.plans.create') }}" class="underline">Create fee structure</a>
            ·
            <a href="{{ route('fees.estimate') }}" class="underline">Open estimate desk</a>
        </div>
    </div>
@else
    <div class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="font-semibold text-slate-900">Year fee estimate</h3>
                <p class="text-xs text-slate-500">{{ $estimate['class_name'] }} · {{ $estimate['session_name'] }} · {{ $estimate['plan_name'] }}</p>
            </div>
            <div class="text-right">
                <div class="text-xs uppercase tracking-wide text-slate-500">Fixed year total</div>
                <div class="text-xl font-bold text-emerald-800">₹{{ number_format((float) $estimate['fixed_year_total'], 2) }}</div>
            </div>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Fixed / compulsory</h4>
                <ul class="mt-2 space-y-1 text-sm">
                    @forelse ($estimate['fixed_lines'] as $line)
                        <li class="flex justify-between gap-2 border-b border-slate-100 py-1">
                            <span>{{ $line['name'] }}@if(! empty($line['is_one_time'])) <span class="text-xs text-slate-400">(one-time)</span>@endif</span>
                            <span class="font-medium">₹{{ number_format((float) $line['amount'], 2) }}</span>
                        </li>
                    @empty
                        <li class="text-slate-500">No fixed lines.</li>
                    @endforelse
                </ul>
                <div class="mt-2 flex justify-between text-sm font-semibold">
                    <span>One-time at admission</span>
                    <span>₹{{ number_format((float) $estimate['one_time_total'], 2) }}</span>
                </div>
            </div>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Non-fixed / optional</h4>
                <ul class="mt-2 space-y-1 text-sm">
                    @forelse ($estimate['optional_lines'] as $line)
                        <li class="flex items-start justify-between gap-2 border-b border-slate-100 py-1">
                            <label class="flex flex-1 items-start gap-2">
                                @if ($selectableOptional)
                                    <input type="checkbox"
                                           name="optional_fee_head_ids[]"
                                           value="{{ $line['head_id'] }}"
                                           class="mt-1"
                                           @checked(in_array((int) $line['head_id'], $selectedOptional, true))>
                                @endif
                                <span>{{ $line['name'] }}</span>
                            </label>
                            <span class="font-medium">₹{{ number_format((float) $line['amount'], 2) }}</span>
                        </li>
                    @empty
                        <li class="text-slate-500">No optional add-ons on this plan.</li>
                    @endforelse
                </ul>
                <div class="mt-2 flex justify-between text-sm">
                    <span>If all optional opted</span>
                    <span class="font-semibold">₹{{ number_format((float) $estimate['estimated_payable_with_all_optional'], 2) }}</span>
                </div>
            </div>
        </div>

        @if (! empty($estimate['instalments']))
            <div class="mt-4">
                <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Instalment schedule (fixed portion)</h4>
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="text-xs uppercase text-slate-500">
                                <th class="py-1">Instalment</th>
                                <th>Due</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($estimate['instalments'] as $inst)
                                <tr class="border-t border-slate-100">
                                    <td class="py-1">{{ $inst['name'] }}</td>
                                    <td>{{ ! empty($inst['due_on']) ? \Illuminate\Support\Carbon::parse($inst['due_on'])->format('d-m-Y') : '—' }}</td>
                                    <td class="text-right font-medium">₹{{ number_format((float) $inst['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if (! empty($estimate['notes']))
            <ul class="mt-3 list-disc space-y-0.5 pl-4 text-xs text-slate-500">
                @foreach ($estimate['notes'] as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
