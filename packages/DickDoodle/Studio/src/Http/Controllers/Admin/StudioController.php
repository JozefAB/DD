<?php

namespace DickDoodle\Studio\Http\Controllers\Admin;

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\AuditLogRepository;
use DickDoodle\Studio\Repositories\CertificateRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\MerchandiseOfferRepository;
use DickDoodle\Studio\Repositories\NewsletterRepository;
use DickDoodle\Studio\Repositories\ProductionJobRepository;
use DickDoodle\Studio\Repositories\ReservationRepository;
use DickDoodle\Studio\Repositories\VisitorRepository;
use DickDoodle\Studio\Services\ArtworkLifecycleService;
use DickDoodle\Studio\Services\CertificateService;
use DickDoodle\Studio\Services\ReservationService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudioController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ArtworkRepository $artworks,
        protected ReservationRepository $reservations,
        protected NewsletterRepository $newsletter,
        protected MerchandiseOfferRepository $merchandiseOffers,
        protected VisitorRepository $visitors,
        protected ProductionJobRepository $productionJobs,
        protected EntitlementRepository $entitlements,
        protected CertificateRepository $certificates,
        protected AuditLogRepository $auditLogs,
        protected ReservationService $reservationService,
        protected ArtworkLifecycleService $artworkLifecycle,
        protected CertificateService $certificateService,
    ) {}

    /**
     * Display the Studio operational dashboard.
     */
    public function index(Request $request): View
    {
        return view('studio::admin.index', [
            'artworks' => $this->artworks->published(),
            'reservations' => $this->reservations->findWhere(['status' => 'active']),
            'subscriberCount' => $this->newsletter->subscribedCount(),
            'visitorCount' => $this->visitors->total(),
            'visitorDays' => $this->visitors->daily(),
            'subscribers' => $this->newsletter->operational($request->string('subscriber_search')->toString()),
            'jobs' => $this->productionJobs->queue(),
            'entitlements' => $this->entitlements->allOperational(),
            'merchandiseOffers' => $this->merchandiseOffers->allOperational(),
        ]);
    }

    /**
     * Release an anomalous reservation with an audit reason.
     */
    public function releaseReservation(Request $request, int $reservation): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $reservation = $this->reservations->findOrFail($reservation);
        $before = $reservation->toArray();

        $this->reservationService->release($reservation, 'admin: '.$data['reason']);
        $this->auditLogs->create([
            'admin_id' => auth()->guard('admin')->id(),
            'action' => 'reservation.released',
            'subject_type' => $reservation::class,
            'subject_id' => $reservation->id,
            'reason' => $data['reason'],
            'before' => $before,
            'after' => $this->reservations->find($reservation->id)->toArray(),
        ]);

        return back()->with('success', trans('studio::app.admin.reservation-released'));
    }

    /**
     * Update a manual production job state.
     */
    public function updateProductionJob(Request $request, int $job): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,asset_ready,in_production,dispatched,cancelled'],
        ]);
        $job = $this->productionJobs->findOrFail($job);
        $before = $job->toArray();
        $changes = ['status' => $data['status']];

        if ($data['status'] === 'dispatched') {
            $changes['dispatched_at'] = now();
        }

        $this->productionJobs->update($changes, $job->id);
        $this->auditLogs->create([
            'admin_id' => auth()->guard('admin')->id(),
            'action' => 'production.status_changed',
            'subject_type' => $job::class,
            'subject_id' => $job->id,
            'before' => $before,
            'after' => $this->productionJobs->find($job->id)->toArray(),
        ]);

        return back()->with('success', trans('studio::app.admin.production-updated'));
    }

    /**
     * Reassign, revoke, or restore an ownership record with a mandatory reason.
     */
    public function updateEntitlement(Request $request, int $entitlement): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'status' => ['required', 'in:pending,active,revoked'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $entitlement = $this->entitlements->findOrFail($entitlement);
        $before = $entitlement->toArray();
        $changes = [
            'customer_id' => $data['customer_id'] ?? null,
            'status' => $data['status'],
        ];

        if ($data['status'] === 'active' && ! $entitlement->activated_at) {
            $changes['activated_at'] = now();
        }

        $this->entitlements->update($changes, $entitlement->id);
        $this->audit('entitlement.updated', $entitlement, $before, $this->entitlements->find($entitlement->id)->toArray(), $data['reason']);

        return back()->with('success', trans('studio::app.admin.entitlement-updated'));
    }

    /**
     * Explicitly re-list a returned original and audit the authorisation.
     */
    public function relistArtwork(Request $request, int $artwork): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $artwork = $this->artworks->findOrFail($artwork);
        $before = $artwork->toArray();
        $updated = $this->artworkLifecycle->relist($artwork->id);
        $this->audit('artwork.relisted', $artwork, $before, $updated->toArray(), $data['reason']);

        return back()->with('success', trans('studio::app.admin.artwork-relisted'));
    }

    /**
     * Store a production master on private storage.
     */
    public function uploadProductionAsset(Request $request, int $artwork): RedirectResponse
    {
        $data = $request->validate([
            'asset' => ['required', 'file', 'max:102400', 'mimes:tif,tiff,png,jpg,jpeg,pdf'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $artwork = $this->artworks->findOrFail($artwork);
        $before = $artwork->toArray();
        $extension = strtolower($data['asset']->extension());
        $path = $data['asset']->storeAs(
            'production/'.$artwork->archive_number,
            Str::uuid().'.'.$extension,
            'private',
        );
        $this->artworks->update(['production_asset_path' => $path], $artwork->id);
        $this->audit('artwork.production_asset_uploaded', $artwork, $before, $this->artworks->find($artwork->id)->toArray(), $data['reason']);

        return back()->with('success', trans('studio::app.admin.asset-uploaded'));
    }

    /**
     * Download a production master only through the authorised admin route.
     */
    public function productionAsset(int $artwork): StreamedResponse
    {
        $artwork = $this->artworks->findOrFail($artwork);

        abort_unless($artwork->production_asset_path && $this->privateDisk()->exists($artwork->production_asset_path), 404);

        return $this->privateDisk()->download(
            $artwork->production_asset_path,
            $artwork->archive_number.'.'.pathinfo($artwork->production_asset_path, PATHINFO_EXTENSION),
        );
    }

    /**
     * Supersede the current certificate and preserve both files and records.
     */
    public function replaceCertificate(Request $request, int $entitlement): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $entitlement = $this->entitlements->findOrFail($entitlement);
        $current = $this->certificates->currentForEntitlement($entitlement->id);
        $replacement = $this->certificateService->replace($entitlement, $data['reason']);
        $this->audit('certificate.replaced', $current, $current->toArray(), $replacement->toArray(), $data['reason']);

        return back()->with('success', trans('studio::app.admin.certificate-replaced'));
    }

    /**
     * Create or update an artwork-specific merchandise offer.
     */
    public function saveMerchandiseOffer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'artwork_id' => ['required', 'integer', 'exists:studio_artworks,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'discount_basis_points' => ['required', 'integer', 'min:0', 'max:10000'],
            'enabled' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $offer = $this->merchandiseOffers->findOneWhere([
            'artwork_id' => $data['artwork_id'],
            'product_id' => $data['product_id'],
        ]);
        $before = $offer?->toArray();
        $values = [
            'discount_basis_points' => $data['discount_basis_points'],
            'enabled' => $request->boolean('enabled'),
        ];
        $offer = $offer
            ? $this->merchandiseOffers->update($values, $offer->id)
            : $this->merchandiseOffers->create([
                'artwork_id' => $data['artwork_id'],
                'product_id' => $data['product_id'],
            ] + $values);
        $this->audit('merchandise_offer.saved', $offer, $before, $offer->toArray(), $data['reason']);

        return back()->with('success', trans('studio::app.admin.offer-saved'));
    }

    /**
     * Export newsletter subscribers as CSV.
     */
    public function subscribersCsv(): StreamedResponse
    {
        $subscribers = $this->newsletter->findWhere(['status' => 'subscribed']);

        return response()->streamDownload(function () use ($subscribers) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['email', 'locale', 'consented_at', 'confirmed_at']);

            foreach ($subscribers as $subscriber) {
                $email = preg_match('/^[=+\-@]/', $subscriber->email) ? "'".$subscriber->email : $subscriber->email;
                fputcsv($stream, [$email, $subscriber->locale, $subscriber->consented_at, $subscriber->confirmed_at]);
            }

            fclose($stream);
        }, 'newsletter-subscribers.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Record an authorised Studio mutation.
     */
    protected function audit(string $action, object $subject, ?array $before, ?array $after, ?string $reason = null): void
    {
        $this->auditLogs->create([
            'admin_id' => auth()->guard('admin')->id(),
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'reason' => $reason,
            'before' => $before,
            'after' => $after,
        ]);
    }

    /**
     * Return private storage without exposing its path.
     */
    protected function privateDisk(): FilesystemAdapter
    {
        return Storage::disk('private');
    }
}
