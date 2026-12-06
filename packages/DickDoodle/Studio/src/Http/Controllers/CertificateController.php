<?php

namespace DickDoodle\Studio\Http\Controllers;

use DickDoodle\Studio\Repositories\CertificateRepository;
use Illuminate\View\View;

class CertificateController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected CertificateRepository $certificates) {}

    /**
     * Display privacy-safe public provenance facts.
     */
    public function verify(string $uuid): View
    {
        $certificate = $this->certificates->findByUuid($uuid);

        abort_unless($certificate, 404);

        $snapshot = collect($certificate->snapshot)->only([
            'certificate_uuid', 'archive_number', 'artwork_title', 'medium',
            'dimensions', 'completion_date', 'artist_name', 'issued_at',
        ])->all();

        return view('studio::certificates.verify', compact('certificate', 'snapshot'));
    }
}
