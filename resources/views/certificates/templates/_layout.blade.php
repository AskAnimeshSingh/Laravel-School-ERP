<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $typeLabel }} — {{ $certificate->certificate_no }}</title>
    <style>
        body { font-family: Georgia, 'Times New Roman', serif; margin: 2rem; color: #1e293b; line-height: 1.5; }
        .sheet { max-width: 800px; margin: 0 auto; border: 2px solid #0b3d2e; padding: 2rem; }
        .school { text-align: center; border-bottom: 1px solid #cbd5e1; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        .school h1 { margin: 0; font-size: 1.5rem; color: #0b3d2e; }
        .school .hi { font-size: 1.1rem; color: #475569; }
        .meta { font-size: 0.85rem; color: #64748b; margin-top: 0.5rem; }
        .verify { margin-top: 2rem; padding: 1rem; background: #f0fdf4; border: 1px dashed #16a34a; font-size: 0.8rem; word-break: break-all; }
        .verify strong { display: block; color: #0b3d2e; }
    </style>
</head>
<body>
<div class="sheet">
    <div class="school">
        <div class="hi">{{ $schoolNameHi ?? '' }}</div>
        <h1>{{ $schoolName }}</h1>
        <div class="meta">Certificate No: {{ $certificate->certificate_no }} · Issued: {{ $certificate->issued_on->format('d-m-Y') }}</div>
    </div>
    @yield('certificate_body')
    <div class="verify">
        <strong>Verify online / ऑनलाइन सत्यापित करें</strong>
        {{ $verifyUrl }}
    </div>
</div>
</body>
</html>