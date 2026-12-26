<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\PublicMediaController;

// Serve uploaded media through Laravel when the public/storage symlink is absent.
Route::get('/storage/{path}', [PublicMediaController::class, 'show'])
    ->where('path', '.*')
    ->name('public-media.storage');

// Homepage
Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/about-us', [PageController::class, 'aboutUs'])->name('about-us');
Route::get('/our-story', [PageController::class, 'ourStory'])->name('our-story');
Route::get('/leadership-board', [PageController::class, 'leadershipBoard'])->name('leadership');
Route::get('/accreditations', [\App\Http\Controllers\AccreditationController::class, 'index'])->name('accreditations');
Route::get('/csr-community-impact', [PageController::class, 'csrCommunityImpact'])->name('csr');
Route::get('/privacy-policy', [PageController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/terms-of-use', [PageController::class, 'termsOfUse'])->name('terms-of-use');
Route::get('/media-gallery', [PageController::class, 'gallery'])->name('media-gallery');
Route::get('/global-university-partners', [PageController::class, 'globalUniversityPartners'])->name('global-partners');
Route::get('/pathway-programs', [PageController::class, 'pathwayPrograms'])->name('pathway-programs');
Route::get('/global-opportunities', [PageController::class, 'globalOpportunities'])->name('global-opportunities');
Route::get('/global-bachelors-pathway', [PageController::class, 'globalBachelorsPathway'])->name('global-bachelors-pathway');
Route::get('/masters-pathways', [PageController::class, 'mastersPathway'])->name('masters-pathways');
Route::get('/educational-tours-edutainment', [PageController::class, 'edutainment'])->name('edutainment');
Route::get('/dual-mba-online', [PageController::class, 'dualMba'])->name('dual-mba');
Route::get('/online-mba-masters-uae', [PageController::class, 'mbaMastersLanding'])->name('mba-masters-landing');
Route::redirect('/masters', '/online-mba-masters-uae', 301);
Route::get('/bachelor-degrees-uae-gcc', [\App\Http\Controllers\BachelorLandingPageController::class, 'show'])
    ->name('bachelor-landing-page');
// The legacy URL used to be a physical public asset. Keep this redirect after removing that file.
Route::redirect('/assets/bachelor-landing-page.html', '/bachelor-degrees-uae-gcc', 301)
    ->name('bachelor-landing-page.legacy');
Route::post('/online-mba-masters-uae/enquire', [\App\Http\Controllers\MbaMastersLandingController::class, 'enquire'])
    ->middleware('throttle:5,1')
    ->name('mba-masters-landing.enquire');

// Thank You (post-form-submission landing)
Route::get('/thank-you', [PageController::class, 'thankYou'])->name('thank-you');

// Contact
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');

// The Blade-rendered Bachelor page submits with Laravel's standard CSRF token.
Route::get('/bachelor-enquiry/config', [\App\Http\Controllers\BachelorLandingEnquiryController::class, 'config'])
    ->name('bachelor-enquiry.config');
Route::post('/bachelor-enquiry', [\App\Http\Controllers\BachelorLandingEnquiryController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('bachelor-enquiry.submit');

Route::post('/newsletter', [\App\Http\Controllers\NewsletterController::class, 'subscribe'])
    ->middleware('throttle:10,1')
    ->name('newsletter.subscribe');


// Blogs
Route::get('/blogs', [\App\Http\Controllers\BlogController::class, 'index'])->name('blogs.index');

// News
Route::get('/news', [\App\Http\Controllers\NewsController::class, 'index'])->name('news.index');

// Programmes — must be registered before the catch-all slug route below
Route::get('/programs', [\App\Http\Controllers\ProgramController::class, 'index'])->name('programs.index');
Route::post('/programs/enquire', [\App\Http\Controllers\ProgramController::class, 'enquire'])
    ->middleware('throttle:5,1')
    ->name('programs.enquire');
Route::get('/programs/{slug}', [\App\Http\Controllers\ProgramController::class, 'show'])->name('programs.show');

// Events
Route::get('/events', [EventController::class, 'index'])->name('events');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/events/{slug}/register', [EventController::class, 'showRegister'])->name('events.register');
Route::post('/events/{slug}/register', [EventController::class, 'submitRegister'])
    ->middleware('throttle:5,1')
    ->name('events.register.submit');

Route::get('/student-success/stories', [\App\Http\Controllers\PageController::class, 'studentSuccessStories'])->name('student-success.stories');
Route::get('/student-success/videos', [\App\Http\Controllers\PageController::class, 'studentSuccessVideos'])->name('student-success.videos');
Route::get('/student-success', [\App\Http\Controllers\PageController::class, 'studentSuccess'])->name('student-success');

Route::redirect('/faculty-voice', '/#faculty-insights', 301);
Route::redirect('/faculty-voice/{slug}', '/#faculty-insights', 301);

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Payment page — reached only through a private link, never linked from the site.
Route::middleware('noindex')->group(function () {
    Route::get('/pay/{token}', [\App\Http\Controllers\PaymentPageController::class, 'show'])->name('pay.show');
    Route::post('/pay/{token}/checkout', [\App\Http\Controllers\PaymentPageController::class, 'checkout'])
        ->middleware('throttle:10,1')
        ->name('pay.checkout');
    Route::get('/pay/{token}/success', [\App\Http\Controllers\PaymentPageController::class, 'success'])->name('pay.success');
    Route::get('/pay/{token}/cancelled', [\App\Http\Controllers\PaymentPageController::class, 'cancelled'])->name('pay.cancelled');
});

// Provider callbacks: no session, no CSRF, signature verified instead.
Route::post('/payments/stripe/webhook', [\App\Http\Controllers\PaymentPageController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('payments.stripe.webhook');

// Unified Detail (root-level permalink)
Route::get('/{slug}', [\App\Http\Controllers\InsightController::class, 'show'])->name('insights.show');
