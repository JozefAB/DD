<?php

namespace DickDoodle\Studio\Http\Controllers;

use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Services\ClaimService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ClaimController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ClaimService $claims,
        protected EntitlementRepository $entitlements,
    ) {}

    /**
     * Display the secure ownership claim page.
     */
    public function show(string $token): View
    {
        return view('studio::claims.show', ['token' => $token]);
    }

    /**
     * Claim ownership for the authenticated customer.
     */
    public function store(string $token): RedirectResponse
    {
        try {
            $this->claims->claim($token, (int) auth()->guard('customer')->id());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('studio.owners.index')->with('success', trans('studio::app.claims.success'));
    }

    /**
     * Display the private-facts claim reissue form.
     */
    public function resendForm(): View
    {
        return view('studio::claims.resend');
    }

    /**
     * Reissue a guest claim after matching order reference and email.
     */
    public function resend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_reference' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);
        $entitlement = $this->entitlements->guestForReissue($data['order_reference'], $data['email']);

        if ($entitlement) {
            $token = $this->claims->issue($entitlement->id);
            $url = route('studio.claims.show', ['token' => $token]);

            Mail::raw(trans('studio::app.claims.email-body', ['url' => $url]), function ($message) use ($entitlement) {
                $message->to($entitlement->guest_email)->subject(trans('studio::app.claims.email-subject'));
            });
        }

        return back()->with('success', trans('studio::app.claims.resend-result'));
    }
}
