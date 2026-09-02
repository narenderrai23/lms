{{-- Site footer: brand blurb + social links, section links, portal logins and
     contact details. Everything is read from Admin → Settings. --}}
@use('App\Support\Frontend')

@php
    $socials = collect([
        'facebook_url'  => ['icon' => 'ti ti-brand-facebook',  'label' => 'Facebook'],
        'instagram_url' => ['icon' => 'ti ti-brand-instagram', 'label' => 'Instagram'],
        'youtube_url'   => ['icon' => 'ti ti-brand-youtube',   'label' => 'YouTube'],
        'linkedin_url'  => ['icon' => 'ti ti-brand-linkedin',  'label' => 'LinkedIn'],
        'twitter_url'   => ['icon' => 'ti ti-brand-x',         'label' => 'X (Twitter)'],
        'pinterest_url' => ['icon' => 'ti ti-brand-pinterest', 'label' => 'Pinterest'],
        'whatsapp_url'  => ['icon' => 'ti ti-brand-whatsapp',  'label' => 'WhatsApp'],
        'messenger_url' => ['icon' => 'ti ti-brand-messenger', 'label' => 'Messenger'],
    ])->map(fn ($meta, $key) => $meta + ['url' => (string) setting($key)])
      ->filter(fn ($s) => filled($s['url']) && $s['url'] !== '#');

    $showSocial = (bool) setting('show_footer_social_profiles', true) && $socials->isNotEmpty();
    $address    = setting('address');
    $phone      = setting('phone_number');
    $email      = setting('email');
    $website    = setting('website_url');
@endphp

<footer class="fe-footer">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <div class="fe-footer-brand mb-3">
                    <img src="{{ asset('img/logo-with-text.png') }}" alt="{{ Frontend::brand() }}">
                </div>
                <p>{{ \Illuminate\Support\Str::limit((string) setting('app_description'), 200) }}</p>

                @if ($showSocial)
                    <div class="fe-social" aria-label="{{ __('Social profiles') }}">
                        @foreach ($socials as $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener" title="{{ $social['label'] }}" aria-label="{{ $social['label'] }}">
                                <i class="{{ $social['icon'] }}"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="col-6 col-lg-2">
                <h5>{{ __('Explore') }}</h5>
                <ul>
                    <li><a href="{{ Frontend::link('home') }}">{{ __('Home') }}</a></li>
                    <li><a href="{{ Frontend::link('courses') }}">{{ __('Courses') }}</a></li>
                    <li><a href="{{ Frontend::link('about') }}">{{ __('About us') }}</a></li>
                    <li><a href="{{ Frontend::link('centers') }}">{{ __('Centers') }}</a></li>
                    <li><a href="{{ Frontend::link('contact') }}">{{ __('Contact') }}</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h5>{{ __('Portals') }}</h5>
                <ul>
                    <li><a href="{{ route('student.login') }}"><i class="ti ti-school me-1"></i>{{ __('Student Login') }}</a></li>
                    <li><a href="{{ route('trainer.login') }}"><i class="ti ti-chalkboard me-1"></i>{{ __('Trainer Login') }}</a></li>
                    <li><a href="{{ route('center.login') }}"><i class="ti ti-building me-1"></i>{{ __('Center Login') }}</a></li>
                    <li><a href="{{ route('admin.login') }}"><i class="ti ti-shield-lock me-1"></i>{{ __('Admin Login') }}</a></li>
                </ul>
            </div>

            <div class="col-lg-3">
                <h5>{{ __('Get in touch') }}</h5>
                <ul class="fe-footer-contact">
                    @if (filled($address))
                        <li><i class="ti ti-map-pin"></i><span>{{ $address }}</span></li>
                    @endif
                    @if (filled($phone))
                        <li><i class="ti ti-phone"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></li>
                    @endif
                    @if (filled($email))
                        <li><i class="ti ti-mail"></i><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                    @endif
                    @if (filled($website) && $website !== '#')
                        <li><i class="ti ti-world"></i><a href="{{ $website }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $website) }}</a></li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="fe-footer-bottom">
            <div>{!! setting('footer_text') !!}</div>
            <div class="d-flex gap-3">
                <a href="{{ route('frontend.privacy') }}">{{ __('Privacy Policy') }}</a>
                <a href="{{ route('frontend.terms') }}">{{ __('Terms & Conditions') }}</a>
            </div>
        </div>
    </div>
</footer>
