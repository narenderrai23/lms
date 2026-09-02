@extends('frontend.layouts.app')
@use('App\Support\Frontend')

@section('title', __('Contact Us'))
@section('meta_description', __('Ask about a course, enrolment or a center — the :brand team will get back to you.', ['brand' => Frontend::brand()]))

@php
    $address  = setting('address');
    $phone    = setting('phone_number');
    $email    = setting('email');
    $whatsapp = setting('whatsapp_url');
    $selectedCourseId = old('course_id') ?: optional($courses->firstWhere('slug', $selected))->id;
@endphp

@section('content')

    <section class="fe-page-hero">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="container position-relative">
            <nav class="fe-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('frontend.index') }}">{{ __('Home') }}</a>
                <span>/</span>
                <span>{{ __('Contact') }}</span>
            </nav>
            <h1>{{ __('Get in touch') }}</h1>
            <p>{{ __('Questions about a course, fees or enrolment? Send us a message and our team will call you back.') }}</p>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">
            <div class="row g-4 g-lg-5">

                <div class="col-lg-5">
                    <div class="d-flex flex-column gap-3 fe-reveal">
                        @if (filled($address))
                            <div class="fe-info">
                                <i class="ti ti-map-pin"></i>
                                <div><strong>{{ __('Head office') }}</strong><span>{{ $address }}</span></div>
                            </div>
                        @endif
                        @if (filled($phone))
                            <div class="fe-info">
                                <i class="ti ti-phone"></i>
                                <div><strong>{{ __('Call us') }}</strong><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></div>
                            </div>
                        @endif
                        @if (filled($email))
                            <div class="fe-info">
                                <i class="ti ti-mail"></i>
                                <div><strong>{{ __('Email') }}</strong><a href="mailto:{{ $email }}">{{ $email }}</a></div>
                            </div>
                        @endif
                        @if (filled($whatsapp) && $whatsapp !== '#')
                            <div class="fe-info">
                                <i class="ti ti-brand-whatsapp"></i>
                                <div><strong>{{ __('WhatsApp') }}</strong><a href="{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('Chat with us') }}</a></div>
                            </div>
                        @endif
                        <div class="fe-info">
                            <i class="ti ti-building"></i>
                            <div>
                                <strong>{{ __('Visit a center') }}</strong>
                                <a href="{{ route('frontend.centers.index') }}">{{ __('See all our centers') }} <i class="ti ti-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="fe-block fe-form fe-reveal" style="--delay: 80ms">
                        <h2>{{ __('Send us a message') }}</h2>

                        @if (session('contact_sent'))
                            <div class="alert alert-success d-flex gap-2 align-items-start" role="status">
                                <i class="ti ti-circle-check fs-5"></i>
                                <div>
                                    <strong>{{ __('Thank you!') }}</strong>
                                    {{ __('We have received your enquiry and will get back to you shortly.') }}
                                </div>
                            </div>
                        @endif

                        @if (session('contact_error'))
                            <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
                                <i class="ti ti-alert-circle fs-5"></i>
                                <div>{{ session('contact_error') }}</div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('frontend.contact.send') }}" novalidate>
                            @csrf

                            {{-- Honeypot: hidden from people, filled by bots. --}}
                            <div class="fe-hp" aria-hidden="true">
                                <label for="website">{{ __('Website') }}</label>
                                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">{{ __('Your name') }} <span class="text-danger">*</span></label>
                                    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100"
                                           class="form-control @error('name') is-invalid @enderror" autocomplete="name">
                                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label">{{ __('Email address') }} <span class="text-danger">*</span></label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="191"
                                           class="form-control @error('email') is-invalid @enderror" autocomplete="email">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="phone" class="form-label">{{ __('Phone number') }}</label>
                                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20"
                                           class="form-control @error('phone') is-invalid @enderror" autocomplete="tel">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="course_id" class="form-label">{{ __('Course of interest') }}</label>
                                    <select id="course_id" name="course_id" class="form-select @error('course_id') is-invalid @enderror">
                                        <option value="">{{ __('Not sure yet') }}</option>
                                        @foreach ($courses as $c)
                                            <option value="{{ $c->id }}" @selected((int) $selectedCourseId === $c->id)>{{ $c->title }}</option>
                                        @endforeach
                                    </select>
                                    @error('course_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12">
                                    <label for="message" class="form-label">{{ __('Message') }} <span class="text-danger">*</span></label>
                                    <textarea id="message" name="message" rows="5" required minlength="10" maxlength="2000"
                                              class="form-control @error('message') is-invalid @enderror"
                                              placeholder="{{ __('Tell us a little about what you are looking for…') }}">{{ old('message') }}</textarea>
                                    @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>

                                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <small class="text-muted">
                                        {{ __('By sending this form you agree to our') }}
                                        <a href="{{ route('frontend.privacy') }}" class="fe-link">{{ __('privacy policy') }}</a>.
                                    </small>
                                    <button type="submit" class="btn fe-btn-primary btn-lg">
                                        <i class="ti ti-send"></i>{{ __('Send message') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>

@endsection
