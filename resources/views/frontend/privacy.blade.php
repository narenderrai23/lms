@extends('frontend.layouts.app')
@use('App\Support\Frontend')

@section('title', __('Privacy Policy'))
@section('meta_description', __('How :brand collects, uses and protects the personal information of learners and website visitors.', ['brand' => Frontend::brand()]))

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
                <span>{{ __('Privacy Policy') }}</span>
            </nav>
            <h1>{{ __('Privacy Policy') }}</h1>
            <p>{{ __('Last updated: :date', ['date' => now()->startOfYear()->isoFormat('LL')]) }}</p>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="fe-block fe-prose fe-legal">
                        <p>{{ __(':brand ("we", "us") operates this website and the learning portal. This policy explains what personal information we collect, why we collect it and how we keep it safe.', ['brand' => $brand]) }}</p>

                        <h2>{{ __('1. Information we collect') }}</h2>
                        <ul>
                            <li><strong>{{ __('Enquiries:') }}</strong> {{ __('your name, email address, phone number, the course you are interested in and your message when you use the contact form.') }}</li>
                            <li><strong>{{ __('Learner accounts:') }}</strong> {{ __('profile, education and contact details recorded at enrolment, plus your learning activity (lessons watched, assessment attempts, certificates).') }}</li>
                            <li><strong>{{ __('Technical data:') }}</strong> {{ __('IP address, browser and device information, and sign-in sessions used to secure your account.') }}</li>
                        </ul>

                        <h2>{{ __('2. How we use it') }}</h2>
                        <ul>
                            <li>{{ __('To respond to enquiries and guide you through enrolment.') }}</li>
                            <li>{{ __('To deliver courses, track progress and issue certificates.') }}</li>
                            <li>{{ __('To send service messages such as one-time passcodes, reminders and important notices.') }}</li>
                            <li>{{ __('To keep the platform secure and improve our courses and services.') }}</li>
                        </ul>

                        <h2>{{ __('3. Sharing') }}</h2>
                        <p>{{ __('We share personal information only with the center and trainer responsible for your batch, and with service providers (hosting, email and SMS delivery, video streaming) who process it on our behalf. We do not sell personal information.') }}</p>

                        <h2>{{ __('4. Cookies') }}</h2>
                        <p>{{ __('The site uses essential cookies to keep you signed in and to protect forms. Analytics cookies, where enabled, help us understand how the site is used.') }}</p>

                        <h2>{{ __('5. Retention & security') }}</h2>
                        <p>{{ __('Learner records are retained for as long as needed to provide the course and maintain certificate records. We use access controls, encryption in transit and regular backups to protect your data.') }}</p>

                        <h2>{{ __('6. Your rights') }}</h2>
                        <p>{{ __('You may ask us to access, correct or delete your personal information, subject to our legal obligations.') }}
                            @if (filled($email))
                                {{ __('Write to us at') }} <a href="mailto:{{ $email }}">{{ $email }}</a>.
                            @endif
                        </p>

                        <h2>{{ __('7. Changes') }}</h2>
                        <p>{{ __('We may update this policy from time to time. The latest version will always be published on this page.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
