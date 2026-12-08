<?php

namespace App\Http\Controllers;

use App\Http\Requests\BachelorLandingEnquiryRequest;
use App\Services\FormMailer;
use App\Services\GoogleRecaptchaVerifier;
use App\Services\ZapierWebhookDispatcher;
use App\Support\ZapierEvents;
use Illuminate\Http\JsonResponse;

class BachelorLandingEnquiryController extends Controller
{
    public function config(GoogleRecaptchaVerifier $recaptchaVerifier): JsonResponse
    {
        $enabled = $recaptchaVerifier->isEnabled();

        return response()->json([
            'recaptcha_enabled' => $enabled,
            'recaptcha_site_key' => $enabled ? config('services.recaptcha.site_key') : null,
        ]);
    }

    public function submit(
        BachelorLandingEnquiryRequest $request,
        FormMailer $formMailer,
        ZapierWebhookDispatcher $zapierWebhookDispatcher,
        GoogleRecaptchaVerifier $recaptchaVerifier
    ): JsonResponse {
        $data = $request->validated();

        // Silently discard bot submissions while preserving a generic success response.
        if (filled($data['website'] ?? null)) {
            return response()->json(['message' => 'Your enquiry has been received.']);
        }

        if (! $recaptchaVerifier->verify($request->input('g-recaptcha-response'))) {
            return response()->json([
                'message' => 'Complete the security check and try again.',
                'errors' => ['recaptcha' => ['The security check could not be verified.']],
            ], 422);
        }

        $fields = [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Phone / WhatsApp' => $data['phone'],
            'Programme of interest' => $data['programme'],
            'Country' => $data['country'],
            'Highest qualification' => $data['qualification'] ?? '',
        ];

        $sent = $formMailer->send(
            $fields,
            'Bachelor programme enquiry: '.$data['programme'],
            ['reply_to' => $data['email']]
        );

        $zapierWebhookDispatcher->dispatch(ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED, [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'programme' => $data['programme'],
            'country' => $data['country'],
            'qualification' => $data['qualification'] ?? '',
        ]);

        if (! $sent) {
            return response()->json([
                'message' => 'We could not send your enquiry just now. Please try again in a moment.',
            ], 503);
        }

        return response()->json([
            'message' => 'Thank you. Your enquiry has been sent to admissions.',
        ]);
    }
}
