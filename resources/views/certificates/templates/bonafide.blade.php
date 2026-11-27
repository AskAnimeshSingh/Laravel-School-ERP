@extends('certificates.templates._layout')

@section('certificate_body')
    <h2 style="text-align:center;">Bonafide Certificate / बोनाफाइड प्रमाण पत्र</h2>
    <p>This is to certify that <strong>{{ $student->fullName() }}</strong>
        bearing admission number <strong>{{ $student->admission_no }}</strong>
        @if ($student->schoolClass)
            of Class {{ $student->schoolClass->name }}
            @if ($student->section)
                ({{ $student->section->name }})
            @endif
        @endif
        is a bonafide student of {{ $schoolName }}.</p>
    <p>यह प्रमाणित किया जाता है कि उपरोक्त विद्यार्थी इस विद्यालय का नियमित छात्र है।</p>
    @if ($certificate->purpose)
        <p><em>Purpose / उद्देश्य:</em> {{ $certificate->purpose }}</p>
    @endif
@endsection