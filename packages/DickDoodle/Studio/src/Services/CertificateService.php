<?php

namespace DickDoodle\Studio\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use DickDoodle\Studio\Repositories\CertificateRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CertificateService
{
    /**
     * Create a new service instance.
     */
    public function __construct(protected CertificateRepository $certificates) {}

    /**
     * Issue one immutable certificate snapshot.
     */
    public function issue(object $entitlement, string $buyerName, string $acquisitionDate): object
    {
        $current = $this->certificates->currentForEntitlement($entitlement->id);

        if ($current) {
            return $current;
        }

        $uuid = (string) Str::uuid();
        $snapshot = [
            'certificate_uuid' => $uuid,
            'archive_number' => $entitlement->artwork->archive_number,
            'artwork_title' => $entitlement->artwork->title,
            'medium' => $entitlement->artwork->medium,
            'dimensions' => $entitlement->artwork->dimensions,
            'completion_date' => $entitlement->artwork->completion_date->toDateString(),
            'artist_name' => 'Richard Doodle',
            'acquisition_date' => $acquisitionDate,
            'buyer_display_name' => $buyerName,
            'order_reference' => $entitlement->order_reference,
            'issued_at' => now()->toIso8601String(),
        ];
        $pdf = Pdf::loadView('studio::certificates.pdf', ['snapshot' => $snapshot]);
        $contents = $pdf->output();
        $path = 'certificates/'.$uuid.'.pdf';

        Storage::disk('private')->put($path, $contents);

        return $this->certificates->create([
            'entitlement_id' => $entitlement->id,
            'uuid' => $uuid,
            'snapshot' => $snapshot,
            'private_path' => $path,
            'checksum' => hash('sha256', $contents),
            'issued_at' => now(),
        ]);
    }

    /**
     * Supersede a certificate and issue a new immutable record.
     */
    public function replace(object $entitlement, string $reason): object
    {
        return DB::transaction(function () use ($entitlement, $reason) {
            $current = $this->certificates->currentForEntitlement($entitlement->id);

            abort_unless($current, 404);

            $uuid = (string) Str::uuid();
            $snapshot = $current->snapshot;
            $snapshot['certificate_uuid'] = $uuid;
            $snapshot['issued_at'] = now()->toIso8601String();
            $pdf = Pdf::loadView('studio::certificates.pdf', ['snapshot' => $snapshot]);
            $contents = $pdf->output();
            $path = 'certificates/'.$uuid.'.pdf';

            Storage::disk('private')->put($path, $contents);
            $this->certificates->update([
                'superseded_at' => now(),
                'superseded_reason' => $reason,
            ], $current->id);

            return $this->certificates->create([
                'entitlement_id' => $entitlement->id,
                'uuid' => $uuid,
                'snapshot' => $snapshot,
                'private_path' => $path,
                'checksum' => hash('sha256', $contents),
                'issued_at' => now(),
                'supersedes_id' => $current->id,
            ]);
        }, 3);
    }
}
