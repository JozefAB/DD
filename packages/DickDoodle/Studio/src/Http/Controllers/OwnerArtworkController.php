<?php

namespace DickDoodle\Studio\Http\Controllers;

use DickDoodle\Studio\Repositories\CertificateRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\MerchandiseOfferRepository;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerArtworkController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected EntitlementRepository $entitlements,
        protected CertificateRepository $certificates,
        protected MerchandiseOfferRepository $offers,
    ) {}

    /**
     * Display artworks owned by the current customer.
     */
    public function index(): View
    {
        return view('studio::owners.index', [
            'entitlements' => $this->entitlements->forCustomer((int) auth()->guard('customer')->id()),
        ]);
    }

    /**
     * Display one owned artwork and its exclusive merchandise.
     */
    public function show(int $entitlement): View
    {
        $entitlement = $this->ownedEntitlement($entitlement);

        return view('studio::owners.show', [
            'entitlement' => $entitlement,
            'offers' => $this->offers->enabledForArtwork($entitlement->artwork_id),
        ]);
    }

    /**
     * Download an immutable owner certificate.
     */
    public function certificate(int $entitlement, int $certificate): StreamedResponse
    {
        $entitlement = $this->ownedEntitlement($entitlement);
        $certificate = $this->certificates->find($certificate);

        abort_unless($certificate && (int) $certificate->entitlement_id === (int) $entitlement->id, 404);

        return $this->privateDisk()->download(
            $certificate->private_path,
            'Richard-Doodle-'.$certificate->uuid.'.pdf',
        );
    }

    /**
     * Return one entitlement only when owned by the current customer.
     */
    protected function ownedEntitlement(int $id): object
    {
        $entitlement = $this->entitlements->ownedBy($id, (int) auth()->guard('customer')->id());

        abort_unless($entitlement, 404);

        return $entitlement;
    }

    /**
     * Return the private filesystem disk.
     */
    protected function privateDisk(): FilesystemAdapter
    {
        return Storage::disk('private');
    }
}
