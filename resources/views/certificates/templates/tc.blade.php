@extends('certificates.templates._layout')

@section('certificate_body')
    <h2 style="text-align:center;">Transfer Certificate / स्थानांतरण प्रमाण पत्र</h2>
    <p>This is to certify that <strong>{{ $student->fullName() }}</strong>
        (Admission No: {{ $student->admission_no }}) was a bonafide student of this institution.</p>
    <p>यह प्रमाणित किया जाता है कि उपरोक्त विद्यार्थी इस विद्यालय का नियमित छात्र था।</p>
    @if ($certificate->purpose)
        <p><em>Purpose / उद्देश्य:</em> {{ $certificate->purpose }}</p>
    @endif
@endsection