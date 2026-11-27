@extends('layouts.app')

@section('title', 'Report cards')

@section('content')
    <x-page-hero :title="'Report cards — '.$exam->name" subtitle="Published only">
        <x-slot:actions>
            <a href="{{ route('exams.show', $exam) }}" class="erp-btn-secondary erp-btn-sm">Exam</a>
        </x-slot:actions>
    </x-page-hero>

    <x-data-table :headers="['Student', 'Status', '']">
        @foreach ($cards as $card)
            <tr>
                <td>{{ $card->student?->admission_no }} — {{ $card->student?->first_name }} {{ $card->student?->last_name }}</td>
                <td><x-status-pill :status="$card->status" /></td>
                <td class="text-right space-x-2">
                    <a href="{{ route('exams.report-cards.show', $card) }}" class="erp-btn-secondary erp-btn-sm">View</a>
                    <a href="{{ route('exams.report-cards.download', $card) }}" class="erp-btn-primary erp-btn-sm">Download</a>
                </td>
            </tr>
        @endforeach
        <x-slot:footer>{{ $cards->links() }}</x-slot:footer>
    </x-data-table>
@endsection