@extends('student::portal.layouts.app')

@section('title', 'My Courses')

{{--
    "My Courses" — responsive course grid built with plain Tailwind CSS
    utility classes (card / badge / progress / button), styled with the portal
    brand palette from the portal's Tailwind v4 browser build.
--}}

@section('content')

    <div class="mb-5 sm:mb-6 animate-fade-up">
        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-ink">{{ __('My Courses') }}</h1>
        <p class="mt-1 text-xs sm:text-sm text-slate-500">{{ __('All the courses you are currently enrolled in.') }}</p>
    </div>

    @if ($enrollments->isEmpty())
        {{-- Empty-state card --}}
        <div class="grid place-items-center text-center rounded-lg bg-white border border-gray-200 shadow-sm px-4 sm:px-6 py-12 sm:py-16">
            <span class="grid place-items-center w-14 h-14 sm:w-16 sm:h-16 mb-4 rounded-2xl bg-brand-50 text-brand-500 text-2xl sm:text-3xl">
                <i class="ti ti-book-off"></i>
            </span>
            <h5 class="text-base sm:text-lg font-semibold text-ink">{{ __('You are not enrolled in any active courses yet') }}</h5>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 max-w-sm">{{ __('When you get enrolled, your courses will show up right here.') }}</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5 lg:gap-6">
            @foreach ($enrollments as $enrollment)
                @php $course = $enrollment->course; @endphp

                {{-- Course card --}}
                <div
                    style="animation-delay: {{ $loop->index * 70 }}ms"
                    class="@container group flex flex-col bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden animate-fade-up
                           transition duration-300 hover:shadow-xl hover:shadow-brand-500/10 hover:-translate-y-1">

                    {{-- Card image / cover --}}
                    <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                        class="relative block rounded-t-lg overflow-hidden
                               grid place-items-center bg-gradient-to-br from-brand-50 to-slate-50 text-brand-200 text-4xl sm:text-5xl">
                        @if ($course->thumbnail_url)
                            <img src="{{ asset($course->thumbnail_url) }}" alt="{{ $course->title }}"
                                class="block w-full h-auto object-cover transition-transform duration-500 ease-in-out group-hover:scale-105">
                        @else
                            <i class="ti ti-book py-16"></i>
                        @endif

                        {{-- Duration badge --}}
                        <span class="absolute top-2.5 right-2.5 sm:top-3 sm:right-3 inline-flex items-center rounded-full bg-white/90 backdrop-blur
                                     px-2.5 py-0.5 text-[11px] font-semibold text-ink shadow-sm">
                            {{ $course->duration_weeks }} {{ __('weeks') }}
                        </span>
                    </a>

                    {{-- Card body --}}
                    <div class="flex flex-col flex-1 p-4 sm:p-5">
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}">
                            <h5 class="text-base font-semibold tracking-tight text-ink line-clamp-2 hover:text-brand-600 transition-colors">
                                {{ $course->title }}
                            </h5>
                        </a>
                        @if (filled($course->summary))
                            {{-- Dropped once the card narrows below 230px — i.e. on the 3/4-column
                                 grid, where there is no room for it. Single/two-column cards are
                                 wider than this and keep the summary. --}}
                            <p class="hidden @min-[230px]:block mt-1.5 text-sm text-slate-500 line-clamp-2">
                                {{ \Illuminate\Support\Str::limit($course->summary, 90) }}
                            </p>
                        @endif

                        {{-- Meta badges --}}
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-brand-50 px-2.5 py-1 font-medium text-brand-600">
                                <i class="ti ti-calendar-event text-sm"></i>
                                {{ optional($enrollment->started_at)->format('d M Y') ?? '—' }}
                            </span>
                            @if ($enrollment->expires_at)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-amber-50 px-2.5 py-1 font-medium text-amber-700">
                                    <i class="ti ti-clock text-sm"></i>
                                    {{ $enrollment->expires_at->format('d M Y') }}
                                </span>
                            @endif
                        </div>

                        {{-- Progress bar --}}
                        <div class="mt-auto pt-4">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="text-slate-500">{{ __('Progress') }}</span>
                                <span class="font-semibold text-ink">{{ $enrollment->progress_percent }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-2 rounded-full bg-brand-grad transition-all duration-500"
                                     style="width: {{ $enrollment->progress_percent }}%"></div>
                            </div>
                        </div>

                        {{-- CTA button --}}
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-brand-grad
                                   px-4 sm:px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/25
                                   transition hover:shadow-brand-500/40 focus:outline-none focus:ring-4 focus:ring-brand-100">
                            <span class="truncate">{{ $enrollment->progress_percent > 0 ? __('Continue') : __('Open Course') }}</span>
                            <i class="ti ti-arrow-right shrink-0"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
