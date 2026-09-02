@extends('frontend.layouts.app')
@use('App\Support\Frontend')

@section('title', __('Terms and Conditions'))
@section('meta_description', __('The terms that apply to using the :brand website, courses and learning portal.', ['brand' => Frontend::brand()]))

@php
    $brand = Frontend::brand();
    $email = setting('email');
@endphp

@section('content')

    <section class="fe-page-hero">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="container position-relative">
            <nav class="fe-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('frontend.index') }}">{{ __('Home') }}</a>
                <span>/</span>
                <span>{{ __('Terms and Conditions') }}</span>
            </nav>
            <h1>{{ __('Terms and Conditions') }}</h1>
            <p>{{ __('Last updated: :date', ['date' => now()->startOfYear()->isoFormat('LL')]) }}</p>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="fe-block fe-prose fe-legal">
                        <p>{{ __('By using this website or enrolling in a course offered by :brand you agree to the terms below. Please read them carefully.', ['brand' => $brand]) }}</p>

                        <h2>{{ __('1. Enrolment') }}</h2>
                        <p>{{ __('Enrolment is confirmed by our team at a center after the applicable fee is paid. Access to the learning portal starts on the enrolment date and runs for the course duration unless stated otherwise.') }}</p>

                        <h2>{{ __('2. Fees & refunds') }}</h2>
                        <p>{{ __('Fees shown on the website are indicative and may vary by center and batch. Fees paid are non-refundable once portal access has been granted, except where required by law.') }}</p>

                        <h2>{{ __('3. Course content') }}</h2>
                        <p>{{ __('All videos, documents, mind maps, assessments and other material are the intellectual property of :brand or its licensors. They are provided for your personal learning only and may not be downloaded, copied, recorded, shared or resold.', ['brand' => $brand]) }}</p>

                        <h2>{{ __('4. Your account') }}</h2>
                        <p>{{ __('Your login is personal. Keep your credentials and one-time passcodes confidential, do not share your account, and tell us immediately if you suspect unauthorised use. We may suspend accounts used in breach of these terms.') }}</p>

                        <h2>{{ __('5. Assessments & certificates') }}</h2>
                        <p>{{ __('Certificates are issued only after all modules are completed and the final assessment is passed. Retakes are at the discretion of the academy. Certificates may be withdrawn if obtained through misconduct.') }}</p>

                        <h2>{{ __('6. Availability') }}</h2>
                        <p>{{ __('We aim to keep the portal available at all times but cannot guarantee uninterrupted access. Content and schedules may change to keep courses current.') }}</p>

                        <h2>{{ __('7. Liability') }}</h2>
                        <p>{{ __('Courses are educational. Completing a course does not by itself constitute a licence to practise; you are responsible for meeting any local professional or regulatory requirements.') }}</p>

                        <h2>{{ __('8. Contact') }}</h2>
                        <p>{{ __('Questions about these terms?') }}
                            @if (filled($email))
                                {{ __('Write to us at') }} <a href="mailto:{{ $email }}">{{ $email }}</a>.
                            @else
                                <a href="{{ \App\Support\Frontend::anchor('contact') }}">{{ __('Contact us') }}</a>.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
