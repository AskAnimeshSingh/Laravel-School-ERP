@extends('layouts.app')

@section('title', 'Templates')

@section('content')
    <x-page-hero title="Notification templates" subtitle="Event × channel × locale" />

    <div class="erp-card overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Event</th>
                    <th class="px-4 py-3">Channel</th>
                    <th class="px-4 py-3">Locale</th>
                    <th class="px-4 py-3">Subject</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($templates as $template)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $template->event_key }}</td>
                        <td class="px-4 py-3">{{ $template->channel }}</td>
                        <td class="px-4 py-3">{{ strtoupper($template->locale) }}</td>
                        <td class="px-4 py-3">{{ $template->subject ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('communication.templates.edit', $template) }}" class="erp-btn-secondary erp-btn-sm">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection