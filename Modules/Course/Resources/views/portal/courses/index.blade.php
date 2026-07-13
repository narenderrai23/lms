@extends('student::portal.layouts.app')

@section('title', 'My Courses')

@section('content')

    <div class="mb-6 animate-fade-up">
        <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ __('My Courses') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('All the courses you are currently enrolled in.') }}</p>
    </div>

    @if ($enrollments->isEmpty())
        <div class="grid place-items-center text-center rounded-2xl bg-white border border-slate-100 px-6 py-16">
            <span class="grid place-items-center w-16 h-16 mb-4 rounded-2xl bg-brand-50 text-brand-500 text-3xl">
                <i class="ti ti-book-off"></i>
            </span>
            <h5 class="text-lg font-semibold text-ink">{{ __('You are not enrolled in any active courses yet') }}</h5>
            <p class="mt-1 text-sm text-slate-500">{{ __('When you get enrolled, your courses will show up right here.') }}
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach ($enrollments as $enrollment)
                @php $course = $enrollment->course; @endphp
                <div
                    style="animation-delay: {{ $loop->index * 70 }}ms"
                    class="group flex flex-col rounded-2xl bg-white border border-slate-100 overflow-hidden animate-fade-up
                            shadow-sm hover:shadow-xl hover:shadow-brand-500/10 hover:-translate-y-1 transition duration-300">
                    <div class="h-56 relative text-white/90 text-4xl overflow-hidden">
                        @if ($course->thumbnail_url)
                            <img src="{{ asset($course->thumbnail_url) }}" alt="{{ $course->title }}"
                                class="absolute inset-0 w-full object-contain transition-transform duration-500 ease-in-out group-hover:[transform:rotateY(180deg)]">
                        @else
                            <i class="ti ti-book"></i>
                        @endif
                        <span
                            class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-white/90 backdrop-blur
                                     text-[11px] font-semibold text-ink shadow-sm">
                            {{ $course->duration_weeks }} {{ __('weeks') }}
                        </span>
                    </div>
                    <div class="flex flex-col flex-1 p-5">
                        <h4 class="text-base font-semibold text-ink line-clamp-2">{{ $course->title }}</h4>
                        <p class="mt-1.5 text-sm text-slate-500 line-clamp-2">
                            {{ \Illuminate\Support\Str::limit($course->summary, 90) }}
                        </p>
                        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="ti ti-calendar-event text-sm text-brand-500"></i>
                                {{ optional($enrollment->started_at)->format('d M Y') ?? '—' }}
                            </span>
                            @if ($enrollment->expires_at)
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="ti ti-clock text-sm text-brand-500"></i>
                                    {{ $enrollment->expires_at->format('d M Y') }}
                                </span>
                            @endif
                        </div>
                        {{-- Progress: lessons this student has watched / opened --}}
                        <div class="mt-auto pt-4">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="text-slate-500">{{ __('Progress') }}</span>
                                <span class="font-semibold text-ink">{{ $enrollment->progress_percent }}%</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-brand-grad transition-all duration-500"
                                     style="width: {{ $enrollment->progress_percent }}%"></div>
                            </div>
                        </div>
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                            class="mt-4 inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl
                                  bg-brand-grad text-white text-sm font-semibold
                                  shadow-lg shadow-brand-500/25 hover:shadow-brand-500/40 transition">
                            {{ $enrollment->progress_percent > 0 ? __('Continue') : __('Open Course') }} <i class="ti ti-arrow-right"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
