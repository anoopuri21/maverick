<?php

namespace App\Http\Controllers;

use App\Http\Requests\BachelorLandingEnquiryRequest;
use App\Services\FormMailer;
use App\Services\GoogleRecaptchaVerifier;
use App\Services\ZapierWebhookDispatcher;
use App\Support\ZapierEvents;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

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
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();

        // Silently discard bot submissions while preserving a generic success response.
        if (filled($data['website'] ?? null)) {
            return $this->successResponse($request, 'Your enquiry has been received.');
        }

        if (! $recaptchaVerifier->verify($request->input('g-recaptcha-response'))) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Complete the security check and try again.',
                    'errors' => ['recaptcha' => ['The security check could not be verified.']],
                ], 422);
            }

            return redirect()
                ->to(route('bachelor-landing-page').'#hero-enquiry')
                ->withInput()
                ->withErrors(['recaptcha' => 'The security check could not be verified.']);
        }

        $timelines = [
            '1-3-months' => '1–3 months',
            '3-6-months' => '3–6 months',
            'more-than-6-months' => 'More than 6 months',
            'not-decided' => 'Not decided',
        ];
        $timeline = $timelines[$data['start_timeline'] ?? ''] ?? '';
        $program = $data['program'] ?? '';

        $fields = [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Phone / WhatsApp' => $data['phone'],
            'Country' => $data['country'] ?? '',
            'Program interested in' => $program,
            'How soon you want to start' => $timeline,
        ];

        $sent = $formMailer->send(
            $fields,
            'Bachelor programme enquiry'.($program !== '' ? ': '.$program : ''),
            ['reply_to' => $data['email']]
        );

        // Keep CRM capture independent from the notification-email result, as on Masters.
        $zapierWebhookDispatcher->dispatch(ZapierEvents::PROGRAM_ENQUIRY_SUBMITTED, [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'country' => $data['country'] ?? '',
            // Keep the legacy CRM field name while matching the Masters form contract.
            'program' => $program,
            'programme' => $program,
            'start_timeline' => $timeline,
            'qualification' => '',
        ]);

        if (! $sent) {
            $message = 'We could not send your enquiry just now. Please try again in a moment.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => $message], 503);
            }

            return redirect()
                ->to(route('bachelor-landing-page').'#hero-enquiry')
                ->withInput()
                ->with('error', $message);
        }

        $formMailer->sendAutoReply($data['email']);

        return $this->successResponse($request, 'Thank you. Your enquiry has been sent to admissions.');
    }

    private function successResponse(
        BachelorLandingEnquiryRequest $request,
        string $message
    ): JsonResponse|RedirectResponse {
        $returnUrl = url()->previous(route('bachelor-landing-page'));

        if ($request->ajax() || $request->wantsJson()) {
            $request->session()->flash('thank_you_previous_url', $returnUrl);

            return response()->json([
                'message' => $message,
                'redirect_url' => route('thank-you'),
            ]);
        }

        return redirect()->route('thank-you')->with('thank_you_previous_url', $returnUrl);
    }
}
