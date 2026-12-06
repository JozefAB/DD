<?php

namespace DickDoodle\Studio\Http\Controllers;

use DickDoodle\Studio\Services\NewsletterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NewsletterController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected NewsletterService $newsletter) {}

    /**
     * Begin double opt-in signup.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);

        $this->newsletter->subscribe($data['email'], app()->getLocale(), 'storefront_homepage');

        return back()->with('success', trans('studio::app.newsletter.check-email'));
    }

    /**
     * Confirm double opt-in signup.
     */
    public function confirm(string $token): RedirectResponse
    {
        $confirmed = $this->newsletter->confirm($token);

        return redirect()->route('shop.home.index')->with(
            $confirmed ? 'success' : 'error',
            trans($confirmed ? 'studio::app.newsletter.confirmed' : 'studio::app.newsletter.invalid'),
        );
    }

    /**
     * Unsubscribe through a signed link.
     */
    public function unsubscribe(int $subscriber): RedirectResponse
    {
        $this->newsletter->unsubscribe($subscriber);

        return redirect()->route('shop.home.index')->with('success', trans('studio::app.newsletter.unsubscribed'));
    }
}
