<?php

namespace App\Http\Controllers;

use App\Http\Requests\CareerApplicationRequest;
use App\Models\OpenPosition;
use App\Services\CareerApplicationService;
use App\Services\GoogleRecaptchaVerifier;
use App\Settings\CareerPageSettings;
use App\Settings\CareerSeoSettings;
use Illuminate\Validation\ValidationException;
use Throwable;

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
     * The application and its resume are persisted on private storage before
     * notification delivery. Mail and CRM failures are retained in the outbox
     * for a later retry without changing the visible form workflow.
     */
    public function apply(
        CareerApplicationRequest $request,
        GoogleRecaptchaVerifier $recaptchaVerifier,
        CareerApplicationService $careerApplications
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

        try {
            $application = $careerApplications->submit(
                $request,
                $position,
                $validated,
                $request->file('resume')
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'We could not send your application right now. Please try again.');
        }

        if (! $application->mailWasSent()) {
            return back()->withInput()->with('error', 'We could not send your application right now. Please try again.');
        }

        return redirect()->route('thank-you')->with('thank_you_previous_url', url()->previous());
    }
}
