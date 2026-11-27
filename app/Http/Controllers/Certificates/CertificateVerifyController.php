<?php

namespace App\Http\Controllers\Certificates;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\View\View;

class CertificateVerifyController extends Controller
{
    public function __invoke(string $token): View
    {
        $certificate = Certificate::query()
            ->with('student:id,first_name,middle_name,last_name')
            ->where('verify_token', $token)
            ->first();

        return view('certificates.verify', [
            'certificate' => $certificate,
            'valid' => $certificate && ! $certificate->isCancelled(),
            'typeLabel' => $certificate
                ? (Certificate::typeLabels()[$certificate->type] ?? $certificate->type)
                : null,
        ]);
    }
}
