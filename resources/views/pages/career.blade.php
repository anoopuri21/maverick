@extends('layouts.app')

@php
    $careerPage = $careerPage ?? safe_settings(\App\Settings\CareerPageSettings::class);
    $careerSeo = $careerSeo ?? safe_settings(\App\Settings\CareerSeoSettings::class);
    $metaTitle = $careerSeo->meta_title ?? 'Career Opportunities | Maverick Business Academy London';
    $metaDescription = $careerSeo->meta_description ?? 'Explore open roles at Maverick Business Academy. Review job details and apply for your next opportunity.';
    $careerHeading = $careerPage->heading ?: 'Explore Open Roles';
    $careerHeadingItalic = $careerPage->heading_italic ?? 'At Maverick';
    $careerDescription = $careerPage->description ?: 'Explore open positions at Maverick Business Academy. Review the job details and apply for the role that matches your experience and goals.';
    $careerCtaLabel = $careerPage->cta_label ?: 'View Open Positions';
    $careerHeroBackground = settings_media_url($careerPage, 'hero_background_image') ?: cached_asset('assets/images/homepage/mba.jpg');
    $oldPositionId = old('position_id');
    $oldPosition = is_scalar($oldPositionId) ? $positions->firstWhere('id', (int) $oldPositionId) : null;
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDescription)

@push('head')
    @include('partials.seo-meta', [
        'seo' => $careerSeo,
        'fallbackTitle' => $metaTitle,
        'fallbackDescription' => $metaDescription,
    ])
@endpush

@if(!empty($careerSeo->custom_body_scripts))
    @push('scripts')
        {!! $careerSeo->custom_body_scripts !!}
    @endpush
@endif

@push('styles')
    <link rel="stylesheet" href="{{ cached_asset('assets/css/components/cinematic-hero.css') }}" />
    <link rel="stylesheet" href="{{ cached_asset('assets/css/career.css') }}" />
@endpush

@section('content')
<section class="career-page">
    <section class="cinematic-hero career-hero" aria-labelledby="career-hero-title">
        <div class="cinematic-hero__bg" aria-hidden="true">
            <div class="cinematic-hero__bg-image" @style(['background-image: url(' . $careerHeroBackground . ')'])></div>
            <div class="cinematic-hero__gradient"></div>
            <div class="cinematic-hero__noise"></div>
            <div class="cinematic-hero__shapes">
                <svg class="cinematic-hero__shape cinematic-hero__shape--1" viewBox="0 0 200 200" fill="none">
                    <circle cx="100" cy="100" r="80" stroke="rgba(255,255,255,0.15)" stroke-width="1" />
                </svg>
                <svg class="cinematic-hero__shape cinematic-hero__shape--2" viewBox="0 0 300 300" fill="none">
                    <circle cx="150" cy="150" r="120" stroke="rgba(220,38,38,0.2)" stroke-width="1" />
                </svg>
                <svg class="cinematic-hero__shape cinematic-hero__shape--3" viewBox="0 0 100 100" fill="none">
                    <rect x="10" y="10" width="80" height="80" rx="8" stroke="rgba(255,255,255,0.15)" stroke-width="1" transform="rotate(20 50 50)" />
                </svg>
            </div>
            <div class="cinematic-hero__particles">
                @for($i = 0; $i < 6; $i++)
                    <div class="cinematic-hero__particle"></div>
                @endfor
            </div>
            <div class="cinematic-hero__scanline"></div>
            <div class="cinematic-hero__corners">
                <div class="cinematic-hero__corner cinematic-hero__corner--tl"></div>
                <div class="cinematic-hero__corner cinematic-hero__corner--tr"></div>
                <div class="cinematic-hero__corner cinematic-hero__corner--bl"></div>
                <div class="cinematic-hero__corner cinematic-hero__corner--br"></div>
            </div>
        </div>

        <div class="container cinematic-hero__content">
            <span class="cinematic-hero__eyebrow">
                <span class="cinematic-hero__eyebrow-line"></span>
                {{ $careerPage->eyebrow ?: 'CAREERS AT MAVERICK' }}
            </span>
            <h1 id="career-hero-title" class="cinematic-hero__title career-hero__title">
                {{ $careerHeading }}
                @if(filled($careerHeadingItalic))
                    <em>{{ $careerHeadingItalic }}</em>
                @endif
            </h1>
            <div class="cinematic-hero__description career-hero__description">
                {!! rich_html($careerDescription) !!}
            </div>
            <a href="#open-positions" class="btn btn--primary career-hero__cta">{{ $careerCtaLabel }}</a>
        </div>
    </section>

    <div class="container">
        <section class="career-openings" id="open-positions" tabindex="-1" aria-labelledby="career-openings-title">
            <div class="career-section-heading">
                <span class="career-section-heading__eyebrow">Open positions</span>
                <h2 id="career-openings-title">Find your next opportunity</h2>
                <p>Select a role to read the job description and apply directly.</p>
            </div>

            @if($positions->isEmpty())
                <div class="career-empty" role="status">
                    {{ $careerPage->empty_message ?: 'No open positions right now. Please check back soon.' }}
                </div>
            @else
                <div class="career-position-list" data-career-accordion>
                    @foreach($positions as $position)
                        <details class="career-position" data-career-position>
                            <summary class="career-position__toggle" data-career-toggle aria-expanded="false">
                                <span class="career-position__heading">
                                    <span class="career-position__title">{{ $position->title }}</span>
                                    <span class="career-position__meta">
                                        @if(filled($position->department))
                                            <span>{{ $position->department }}</span>
                                        @endif
                                        @if(filled($position->location))
                                            <span>{{ $position->location }}</span>
                                        @endif
                                        @if(filled($position->employment_type))
                                            <span class="career-position__type">{{ $position->employment_type }}</span>
                                        @endif
                                    </span>
                                </span>
                                <span class="career-position__icon" aria-hidden="true"></span>
                            </summary>

                            <div class="career-position__panel" data-career-panel>
                                <div class="career-position__details">
                                    @if(filled($position->summary))
                                        <p class="career-position__summary">{{ $position->summary }}</p>
                                    @endif

                                    @if(filled($position->description))
                                        <div class="career-position__richtext">
                                            <h3>Job Description</h3>
                                            {!! rich_html($position->description) !!}
                                        </div>
                                    @endif

                                    @if(filled($position->responsibilities))
                                        <div class="career-position__richtext">
                                            <h3>Responsibilities</h3>
                                            {!! rich_html($position->responsibilities) !!}
                                        </div>
                                    @endif

                                    @if(filled($position->requirements))
                                        <div class="career-position__richtext">
                                            <h3>Requirements</h3>
                                            {!! rich_html($position->requirements) !!}
                                        </div>
                                    @endif

                                    @if(filled($position->salary_range) || $position->closed_at)
                                        <dl class="career-position__facts">
                                            @if(filled($position->salary_range))
                                                <div>
                                                    <dt>Salary range</dt>
                                                    <dd>{{ $position->salary_range }}</dd>
                                                </div>
                                            @endif
                                            @if($position->closed_at)
                                                <div>
                                                    <dt>Closing date</dt>
                                                    <dd>{{ $position->closed_at->format('M d, Y') }}</dd>
                                                </div>
                                            @endif
                                        </dl>
                                    @endif

                                    <button
                                        type="button"
                                        class="career-apply-button"
                                        data-career-apply
                                        data-position-id="{{ $position->id }}"
                                        data-position-title="{{ $position->title }}"
                                        aria-haspopup="dialog"
                                        aria-controls="career-application-modal"
                                        aria-label="Apply Now for {{ $position->title }}"
                                    >
                                        Apply Now <span aria-hidden="true">→</span>
                                    </button>
                                </div>
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</section>

<div
    class="career-modal"
    id="career-application-modal"
    data-career-modal
    data-open-on-load="{{ $errors->any() || session('error') ? 'true' : 'false' }}"
    hidden
>
    <div class="career-modal__backdrop" data-career-close></div>
    <div class="career-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="career-modal-title">
        <button type="button" class="career-modal__close" data-career-close aria-label="Close application form">
            <span aria-hidden="true">×</span>
        </button>

        <div class="career-modal__header">
            <span class="career-modal__eyebrow">Career application</span>
            <h2 id="career-modal-title">{{ $careerPage->form_title ?: 'Apply for this position' }}</h2>
            <p>
                {{ $careerPage->form_subtitle ?: 'Share your details and resume. Our People team will review your application.' }}
            </p>
            <p class="career-modal__position">Applying for <strong data-career-modal-position>{{ $oldPosition?->title ?? 'this position' }}</strong></p>
        </div>

        @if(session('error'))
            <div class="form-alert form-alert--error" role="alert">{{ session('error') }}</div>
        @endif
        @error('position_id')
            <div class="form-alert form-alert--error" role="alert">{{ $message }}</div>
        @enderror

        <form
            action="{{ route('career.apply') }}"
            method="POST"
            enctype="multipart/form-data"
            class="career-application-form"
            data-career-form
        >
            @csrf
            <input type="hidden" name="position_id" data-career-position-id value="{{ old('position_id', $oldPosition?->id ?? '') }}" />

            <div class="form-honeypot" aria-hidden="true">
                <label for="career-website">Please leave this field empty</label>
                <input type="text" id="career-website" name="website" value="" autocomplete="off" tabindex="-1" />
            </div>

            <div class="form-group-grid">
                <div class="form-group">
                    <label for="career-name" class="form-label">Full Name <span class="required-star" aria-hidden="true">*</span></label>
                    <input type="text" id="career-name" name="name" class="form-input @error('name') form-input--error @enderror" value="{{ old('name') }}" autocomplete="name" required />
                    @error('name')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label for="career-email" class="form-label">Email Address <span class="required-star" aria-hidden="true">*</span></label>
                    <input type="email" id="career-email" name="email" class="form-input @error('email') form-input--error @enderror" value="{{ old('email') }}" autocomplete="email" required />
                    @error('email')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-group-grid">
                <div class="form-group">
                    <label for="career-phone" class="form-label">Phone Number</label>
                    <input type="tel" id="career-phone" name="phone" class="form-input @error('phone') form-input--error @enderror" value="{{ old('phone') }}" autocomplete="tel" />
                    @error('phone')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
                </div>
                <div class="form-group">
                    <label for="career-linkedin" class="form-label">LinkedIn Profile</label>
                    <input type="url" id="career-linkedin" name="linkedin" class="form-input @error('linkedin') form-input--error @enderror" value="{{ old('linkedin') }}" placeholder="https://www.linkedin.com/in/your-profile" autocomplete="url" />
                    @error('linkedin')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-group">
                <label for="career-message" class="form-label">A short note about you</label>
                <textarea id="career-message" name="message" rows="4" class="form-textarea @error('message') form-textarea--error @enderror" placeholder="Tell us briefly about your experience and interest in this role">{{ old('message') }}</textarea>
                @error('message')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
            </div>

            <div class="form-group">
                <label for="career-resume" class="form-label">Resume <span class="required-star" aria-hidden="true">*</span></label>
                <input
                    type="file"
                    id="career-resume"
                    name="resume"
                    class="form-input career-file-input @error('resume') form-input--error @enderror"
                    accept=".pdf,.doc,.docx"
                    data-career-resume
                    required
                />
                <span class="career-form-hint">PDF, DOC or DOCX only. Maximum file size: 5 MB.</span>
                @error('resume')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
                <span class="form-error-msg" data-career-file-error role="alert" hidden></span>
            </div>

            @if(recaptcha_enabled())
                <div class="form-group career-recaptcha">
                    <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" aria-label="reCAPTCHA verification"></div>
                    @error('recaptcha')<span class="form-error-msg" role="alert">{{ $message }}</span>@enderror
                </div>
                @once
                    @push('scripts')
                        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                    @endpush
                @endonce
            @endif

            <div class="form-group career-application-form__submit">
                <button type="submit" class="btn btn-submit-form" data-career-submit>
                    <span>Submit Application</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ cached_asset('assets/js/career.js') }}" defer></script>
@endpush
