<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sensitive student profile fields
    |--------------------------------------------------------------------------
    |
    | Corrections to these fields require a formal correction request with
    | reason (and supporting document where provided). Admission number,
    | date of birth, and identity-related fields must never be edited
    | silently on the routine profile form.
    |
    */

    'sensitive_fields' => [
        'admission_no' => 'Admission number',
        'date_of_birth' => 'Date of birth',
        'aadhaar_last4' => 'Aadhaar (last 4)',
        'first_name' => 'First name (identity)',
        'last_name' => 'Last name (identity)',
    ],

    'management_sensitive_fields' => [
        'admission_no',
        'date_of_birth',
        'aadhaar_last4',
    ],

];
