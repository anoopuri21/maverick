<?php

namespace App\Http\Controllers;

use App\Http\Requests\CareerApplicationRequest;
use App\Models\OpenPosition;
use App\Services\FormMailer;
use App\Services\GoogleRecaptchaVerifier;
use App\Services\ZapierWebhookDispatcher;
use App\Settings\CareerPageSettings;
use App\Settings\CareerSeoSettings;
use App\Support\ZapierEvents;
use Illuminate\Validation\ValidationException;

class CareerController extends Controller
{
    /**
     * Display the Career page and its currently open positions.
     */
    public function index()
    {
        $positions = OpenPosition::query()
            ->open()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('pages.career', [
            'positions' => $positions,
            'careerPage' => safe_settings(CareerPageSettings::class),
            'careerSeo' => safe_settings(CareerSeoSettings::class),
        ]);
    }

    /**
     * Handle a position-specific career application.
     *
     * The resume is attached directly to the notification email. It is never
     * written to a public disk or retained as a downloadable application file.
     */
    public function apply(
        CareerApplicationRequest $request,
        GoogleRecaptchaVerifier $recaptchaVerifier,
        FormMailer $formMailer,
        ZapierWebhookDispatcher $zapierWebhookDispatcher
    ) {
        $validated = $request->validated();

        // A filled honeypot is a bot. Return the same success response without
        // sending mail, attaching a file, or notifying the CRM.
        if (filled($validated['website'] ?? null)) {
            return redirect()->route('thank-you')->with('thank_you_previous_url', url()->previous());
        }

        $position = OpenPosition::query()->open()->find($validated['position_id']);

        if (! $position) {
            throw ValidationException::withMessages([
                'position_id' => 'This position is no longer open. Please choose another opening.',
            ]);
        }

        if (! $recaptchaVerifier->verify($request->input('g-recaptcha-response'))) {
            throw ValidationException::withMessages([
                'recaptcha' => 'Please complete the reCAPTCHA verification and try again.',
            ]);
        }

        $resume = $request->file('resume');

        $sent = $formMailer->send([
            'Position' => $position->title,
            'Name' => $validated['name'],
            'Email' => $validated['email'],
            'Phone' => $validated['phone'] ?? '',
            'LinkedIn' => $validated['linkedin'] ?? '',
            'Message' => $validated['message'] ?? '',
        ], 'New Career Application: '.$position->title, [
            'reply_to' => $validated['email'],
            'attachments' => [$resume],
        ]);

        // CRM capture is independent of the notification email. Deliberately
        // exclude the uploaded file and all anti-spam fields from the payload.
        $zapierWebhookDispatcher->dispatch(ZapierEvents::CAREER_APPLICATION_SUBMITTED, [
            'position_id' => $position->id,
            'position' => $position->title,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? '',
            'linkedin' => $validated['linkedin'] ?? '',
            'message' => $validated['message'] ?? '',
        ]);

        if (! $sent) {
            return back()->withInput()->with('error', 'We could not send your application right now. Please try again.');
        }

        return redirect()->route('thank-you')->with('thank_you_previous_url', url()->previous());
    }
}
