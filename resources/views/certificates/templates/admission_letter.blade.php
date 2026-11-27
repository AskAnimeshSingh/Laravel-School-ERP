@extends('certificates.templates._layout')

@section('certificate_body')
    <h2 style="text-align:center;">Admission Letter / प्रवेश पत्र</h2>
    <p>Dear Parent/Guardian,</p>
    <p>We are pleased to inform you that <strong>{{ $student->fullName() }}</strong>
        has been granted admission to {{ $schoolName }} for the academic session
        {{ $certificate->academicSession?->name }}.</p>
    <p>प्रिय अभिभावक, उपरोक्त विद्यार्थी को सत्र {{ $certificate->academicSession?->name }} में प्रवेश दिया गया है।</p>
    <p><strong>Admission No:</strong> {{ $student->admission_no }}</p>
@endsection