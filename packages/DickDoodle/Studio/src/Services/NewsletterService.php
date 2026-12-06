<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\NewsletterRepository;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class NewsletterService
{
    /**
     * Create a new service instance.
     */
    public function __construct(protected NewsletterRepository $subscribers) {}

    /**
     * Create or refresh a pending double-opt-in subscription.
     */
    public function subscribe(string $email, string $locale, string $source): void
    {
        $email = mb_strtolower(trim($email));
        $token = bin2hex(random_bytes(32));
        $subscriber = $this->subscribers->findByEmail($email);
        $data = [
            'locale' => $locale,
            'status' => 'pending',
            'confirmation_token_hash' => hash('sha256', $token),
            'consented_at' => now(),
            'consent_source' => $source,
            'confirmed_at' => null,
            'unsubscribed_at' => null,
        ];

        $subscriber
            ? $this->subscribers->update($data, $subscriber->id)
            : $this->subscribers->create(['email' => $email] + $data);

        $url = route('studio.newsletter.confirm', ['token' => $token]);

        Mail::raw(trans('studio::app.newsletter.confirm-body', ['url' => $url]), function ($message) use ($email) {
            $message->to($email)->subject(trans('studio::app.newsletter.confirm-subject'));
        });
    }

    /**
     * Confirm a pending subscription.
     */
    public function confirm(string $token): bool
    {
        $subscriber = $this->subscribers->findPendingByToken(hash('sha256', $token));

        if (! $subscriber) {
            return false;
        }

        $this->subscribers->update([
            'status' => 'subscribed',
            'confirmation_token_hash' => null,
            'confirmed_at' => now(),
        ], $subscriber->id);

        $url = URL::temporarySignedRoute(
            'studio.newsletter.unsubscribe',
            now()->addYears(10),
            ['subscriber' => $subscriber->id],
        );

        Mail::raw(trans('studio::app.newsletter.welcome-body', ['url' => $url]), function ($message) use ($subscriber) {
            $message->to($subscriber->email)->subject(trans('studio::app.newsletter.welcome-subject'));
        });

        return true;
    }

    /**
     * Unsubscribe a confirmed subscriber.
     */
    public function unsubscribe(int $subscriberId): void
    {
        $this->subscribers->update([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
        ], $subscriberId);
    }
}
