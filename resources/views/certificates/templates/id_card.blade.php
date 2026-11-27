@extends('certificates.templates._layout')

@section('certificate_body')
    <h2 style="text-align:center;">Student ID Card / विद्यार्थी पहचान पत्र</h2>
    <p><strong>Name / नाम:</strong> {{ $student->fullName() }}</p>
    <p><strong>Admission No:</strong> {{ $student->admission_no }}</p>
    @if ($student->schoolClass)
        <p><strong>Class / कक्षा:</strong> {{ $student->schoolClass->name }} @if($student->section) · {{ $student->section->name }} @endif</p>
    @endif
    <p><strong>Session:</strong> {{ $certificate->academicSession?->name }}</p>
@endsection