@extends('frontend.layouts.app')
@use('App\Support\Frontend')

@section('title', __('Courses'))
@section('meta_description', __('Browse professional beauty, wellness and aesthetics courses from :brand — video lessons, assessments and certification.', ['brand' => Frontend::brand()]))

@section('content')

    <section class="fe-page-hero">
        <div class="fe-hero-blob fe-hero-blob-1"></div>
        <div class="container position-relative">
            <nav class="fe-breadcrumb" aria-label="breadcrumb">
                <a href="{{ route('frontend.index') }}">{{ __('Home') }}</a>
                <span>/</span>
                <span>{{ __('Courses') }}</span>
            </nav>
            <h1>{{ __('Our courses') }}</h1>
            <p>{{ __('Structured programmes with video lessons, study material and assessments. Pick one and send us an enquiry to get enrolled.') }}</p>
        </div>
    </section>

    <section class="fe-section">
        <div class="container">

            <form method="GET" action="{{ route('frontend.courses.index') }}" class="fe-search mb-4" role="search">
                <div class="flex-grow-1 position-relative">
                    <input type="search" name="q" value="{{ $q }}" class="form-control"
                           placeholder="{{ __('Search courses by name or code…') }}" aria-label="{{ __('Search courses') }}">
                </div>
                <select name="sort" class="form-select w-auto" aria-label="{{ __('Sort courses') }}" onchange="this.form.submit()">
                    <option value="latest"   @selected($sort === 'latest')>{{ __('Newest first') }}</option>
                    <option value="title"    @selected($sort === 'title')>{{ __('Title A–Z') }}</option>
                    <option value="duration" @selected($sort === 'duration')>{{ __('Shortest first') }}</option>
                </select>
                <button type="submit" class="btn fe-btn-brand"><i class="ti ti-search"></i>{{ __('Search') }}</button>
                @if ($q !== '')
                    <a href="{{ route('frontend.courses.index') }}" class="btn fe-btn-outline"><i class="ti ti-x"></i>{{ __('Clear') }}</a>
                @endif
            </form>

            <p class="text-muted small mb-4">
                @if ($q !== '')
                    {{ trans_choice(':count course found for ":q"|:count courses found for ":q"', $courses->total(), ['q' => $q]) }}
                @else
                    {{ trans_choice(':count course available|:count courses available', $courses->total()) }}
                @endif
            </p>

            @if ($courses->isEmpty())
                <div class="fe-empty">
                    <i class="ti ti-search-off"></i>
                    <h3 class="h5 fw-bold">{{ __('No courses match your search') }}</h3>
                    <p class="mb-3">{{ __('Try a different keyword, or tell us what you are looking for.') }}</p>
                    <a href="{{ route('frontend.contact') }}" class="btn fe-btn-primary"><i class="ti ti-message-circle"></i>{{ __('Contact us') }}</a>
                </div>
            @else
                <div class="row g-4">
                    @foreach ($courses as $course)
                        <div class="col-md-6 col-lg-4 fe-reveal" style="--delay: {{ ($loop->index % 3) * 70 }}ms">
                            @include('frontend.partials.course-card', ['course' => $course])
                        </div>
                    @endforeach
                </div>

                <div class="fe-pagination mt-5 d-flex justify-content-center">
                    {{ $courses->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>

@endsection
