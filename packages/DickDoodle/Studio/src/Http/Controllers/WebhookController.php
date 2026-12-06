<?php

namespace DickDoodle\Studio\Http\Controllers;

use DickDoodle\Studio\Services\PaymentEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Stripe\Webhook;
use Throwable;

class WebhookController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected PaymentEventService $events) {}

    /**
     * Verify and process Stripe webhook events.
     */
    public function stripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        if (! config('studio.stripe.webhook_secret')) {
            return response()->json(['received' => false], 503);
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                (string) $request->header('Stripe-Signature'),
                (string) config('studio.stripe.webhook_secret'),
            );
        } catch (Throwable) {
            return response()->json(['received' => false], 400);
        }
        $object = $event->data->object;
        $transactionId = $object->payment_intent ?? $object->id ?? null;
        $succeeded = match (true) {
            in_array($event->type, [
                'checkout.session.completed',
                'checkout.session.async_payment_succeeded',
                'payment_intent.succeeded',
            ], true) => true,
            in_array($event->type, [
                'checkout.session.expired',
                'checkout.session.async_payment_failed',
                'payment_intent.payment_failed',
                'payment_intent.canceled',
            ], true) => false,
            default => null,
        };

        $this->events->process('stripe', $event->id, $payload, $transactionId, $succeeded);

        return response()->json(['received' => true]);
    }

    /**
     * Verify and process PayPal webhook events through the official API.
     */
    public function paypal(Request $request): JsonResponse
    {
        if (
            ! config('studio.paypal.client_id')
            || ! config('studio.paypal.client_secret')
            || ! config('studio.paypal.webhook_id')
        ) {
            return response()->json(['received' => false], 503);
        }

        try {
            $baseUrl = config('studio.paypal.sandbox')
                ? 'https://api-m.sandbox.paypal.com'
                : 'https://api-m.paypal.com';
            $token = Http::withBasicAuth(
                (string) config('studio.paypal.client_id'),
                (string) config('studio.paypal.client_secret'),
            )->asForm()->post($baseUrl.'/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json('access_token');
            $verification = Http::withToken($token)->post($baseUrl.'/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $request->header('PayPal-Auth-Algo'),
                'cert_url' => $request->header('PayPal-Cert-Url'),
                'transmission_id' => $request->header('PayPal-Transmission-Id'),
                'transmission_sig' => $request->header('PayPal-Transmission-Sig'),
                'transmission_time' => $request->header('PayPal-Transmission-Time'),
                'webhook_id' => config('studio.paypal.webhook_id'),
                'webhook_event' => $request->json()->all(),
            ])->throw();
        } catch (Throwable) {
            return response()->json(['received' => false], 400);
        }

        abort_unless($verification->json('verification_status') === 'SUCCESS', 400);

        $eventId = (string) $request->json('id');
        $eventType = (string) $request->json('event_type');
        $transactionId = $request->json('resource.id');
        $succeeded = match (true) {
            in_array($eventType, ['PAYMENT.CAPTURE.COMPLETED', 'CHECKOUT.ORDER.COMPLETED'], true) => true,
            in_array($eventType, [
                'PAYMENT.CAPTURE.DENIED',
                'PAYMENT.CAPTURE.REVERSED',
                'CHECKOUT.PAYMENT-APPROVAL.REVERSED',
                'CHECKOUT.ORDER.VOIDED',
            ], true) => false,
            default => null,
        };

        $this->events->process('paypal', $eventId, $request->getContent(), $transactionId, $succeeded);

        return response()->json(['received' => true]);
    }
}
