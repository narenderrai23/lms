@extends('student::portal.layouts.app')

@section('title', 'Dashboard')

@php
    use Illuminate\Support\Str;

    $user = Auth::guard('student')->user();

    $enrollments = \Modules\Course\Models\CourseEnrollment::with([
            'course.modules.contents',   // needed for content-view progress
            'moduleCompletions',         // avoid N+1 in progressPercent()
            'contentViews',              // avoid N+1 in contentProgressPercent()
        ])
        ->where('student_id', $user->id)
        ->active()
        ->get();

    // Attach a real progress % to each enrollment from the cached summary
    // (content-view progress: lessons viewed / total lessons). The cache is
    // shared with the My Courses list + course page and refreshed automatically
    // whenever the student watches more.
    $enrollments->each(fn ($e) => $e->progress = $e->progressSummary()['content_percent']);

    $activeCount  = $enrollments->count();
    $avgProgress  = $activeCount ? (int) round($enrollments->avg('progress')) : 0;
    $completed    = $enrollments->where('progress', 100)->count();

    // "Continue learning" = the in-progress course with the most momentum
    // (highest progress that isn't finished), else the first enrollment.
    $continue = $enrollments->where('progress', '<', 100)->sortByDesc('progress')->first()
                ?? $enrollments->first();

    // Upcoming deadlines from enrollment expiry dates.
    $deadlines = $enrollments
        ->filter(fn ($e) => $e->expires_at && $e->expires_at->isFuture())
        ->sortBy('expires_at')
        ->take(4);

    $greeting = (int) now()->format('G') < 12 ? __('Good morning')
              : ((int) now()->format('G') < 17 ? __('Good afternoon') : __('Good evening'));

    // Module "kind" → [label, tailwind badge tone] for the modules table.
    $kinds = [
        'theory'     => [__('course::text.kind_theory'),     'bg-brand-50 text-brand-600'],
        'practical'  => [__('course::text.kind_practical'),  'bg-sky-50 text-sky-600'],
        'live'       => [__('course::text.kind_live'),       'bg-amber-50 text-amber-600'],
        'assessment' => [__('course::text.kind_assessment'), 'bg-pink-50 text-pink-600'],
    ];
    $kindMeta = fn ($k) => $kinds[$k] ?? [Str::title($k), 'bg-slate-100 text-slate-500'];

    $totalModules = $enrollments->sum(fn ($e) => $e->course->modules->count());
@endphp

@section('content')

{{-- Decorative dual-wave background: purple→blue (top-right), purple→cyan
     (bottom-left), clean center. Scoped to the content area (offset past the
     sidebar on desktop) and behind the cards. --}}
<div aria-hidden="true" class="fixed inset-0 lg:left-[264px] -z-10 overflow-hidden pointer-events-none">
    <div class="absolute -top-40 -right-40 w-[44rem] h-[44rem] rounded-full blur-3xl opacity-50"
         style="background: radial-gradient(circle, rgba(109,94,252,.55), rgba(37,99,235,.45) 58%, transparent 72%);"></div>
    <div class="absolute -bottom-40 -left-40 w-[44rem] h-[44rem] rounded-full blur-3xl opacity-50"
         style="background: radial-gradient(circle, rgba(124,58,237,.50), rgba(6,182,212,.45) 58%, transparent 72%);"></div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    {{-- ═══════════════════ MAIN COLUMN ═══════════════════ --}}
    <div class="xl:col-span-2 space-y-6">

        {{-- Continue learning banner --}}
        @if ($continue)
            @php $cc = $continue->course; @endphp
            <div class="relative overflow-hidden rounded-3xl bg-brand-grad text-white p-7 sm:p-8 shadow-xl shadow-brand-500/20 animate-scale-in">
                <div class="absolute -top-12 -right-10 w-56 h-56 rounded-full bg-white/10 animate-float"></div>
                <div class="absolute bottom-0 right-24 w-24 h-24 rounded-full bg-white/10 animate-float [animation-delay:1.6s]"></div>
                <div class="relative">
                    <p class="text-white/80 text-sm font-medium mb-1">{{ $greeting }}, {{ Str::before($user->name, ' ') }} <span class="inline-block animate__animated animate__swing animate__infinite animate__slower">👋</span></p>
                    <p class="text-white/70 text-xs uppercase tracking-widest mb-2">{{ __('Continue learning') }}</p>
                    <h2 class="text-2xl sm:text-3xl font-extrabold mb-4 max-w-xl">{{ $cc->title }}</h2>

                    <div class="flex items-center gap-3 max-w-md mb-5">
                        <div class="flex-1 h-2.5 rounded-full bg-white/25 overflow-hidden">
                            <div class="h-full rounded-full bg-white origin-left animate-grow-x" style="width: {{ $continue->progress }}%"></div>
                        </div>
                        <span class="text-sm font-bold tabular-nums">{{ $continue->progress }}%</span>
                    </div>

                    <a href="{{ route('student.portal.courses.show', $continue->course_id) }}"
                       data-anim-hover="pulse"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white text-brand-600 font-semibold shadow-sm hover:bg-white/90 transition">
                        <i class="ti ti-player-play"></i>{{ $continue->progress > 0 ? __('Resume course') : __('Start course') }}
                    </a>
                </div>
            </div>
        @else
            <div class="relative overflow-hidden rounded-3xl bg-brand-grad text-white p-8 shadow-xl shadow-brand-500/20 animate-scale-in">
                <div class="absolute -top-12 -right-10 w-56 h-56 rounded-full bg-white/10 animate-float"></div>
                <div class="relative">
                    <h2 class="text-2xl sm:text-3xl font-extrabold mb-2">{{ $greeting }}, {{ Str::before($user->name, ' ') }} <span class="inline-block animate__animated animate__swing animate__infinite animate__slower">👋</span></h2>
                    <p class="text-white/85">{{ __('You have no active courses yet. They will appear here once you are enrolled.') }}</p>
                </div>
            </div>
        @endif

        {{-- Quick stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @php
                $tiles = [
                    ['ti-book',         'bg-brand-50 text-brand-600',     $activeCount,        __('Active Courses')],
                    ['ti-chart-line',   'bg-sky-50 text-sky-600',         $avgProgress.'%',    __('Avg. Progress')],
                    ['ti-trophy',       'bg-amber-50 text-amber-600',     $completed,          __('Completed')],
                    ['ti-stack',        'bg-pink-50 text-pink-600',       $totalModules,       __('Total Modules')],
                ];
            @endphp
            @foreach ($tiles as [$icon, $tone, $value, $label])
                <div class="p-5 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 animate-fade-up hover:-translate-y-1 transition-transform"
                     style="animation-delay: {{ $loop->index * 80 }}ms">
                    <span class="grid place-items-center w-11 h-11 rounded-xl text-xl mb-3 {{ $tone }}">
                        <i class="ti {{ $icon }}"></i>
                    </span>
                    <p class="text-2xl font-extrabold leading-none">{{ $value }}</p>
                    <p class="text-xs text-slate-500 mt-1.5">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        {{-- In-progress courses with rings --}}
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold">{{ __('My Courses') }}</h3>
                @if ($enrollments->isNotEmpty() && Route::has('student.portal.courses.index'))
                    <a href="{{ route('student.portal.courses.index') }}"
                       class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700">
                        {{ __('View all') }} <i class="ti ti-arrow-right"></i>
                    </a>
                @endif
            </div>

            @if ($enrollments->isEmpty())
                <div class="rounded-3xl bg-white border border-slate-100 shadow-sm py-14 text-center">
                    <i class="ti ti-book text-5xl text-slate-300"></i>
                    <h5 class="mt-3 font-semibold text-lg">{{ __('No active courses yet') }}</h5>
                    <p class="text-slate-500">{{ __('Once you are enrolled, your courses will appear here.') }}</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($enrollments as $enrollment)
                        @php
                            $course = $enrollment->course;
                            $p = $enrollment->progress;
                            // SVG ring geometry (r=20 → circumference ≈ 125.66)
                            $circ = 125.66;
                            $dash = $circ - ($circ * $p / 100);
                        @endphp
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                           class="group flex items-center gap-4 p-4 rounded-2xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40
                                  hover:border-brand-100 hover:shadow-md hover:-translate-y-0.5 transition animate-fade-up"
                           style="animation-delay: {{ $loop->index * 70 }}ms">
                            {{-- Cover / icon — keeps the image's natural aspect ratio (fixed height, auto width) --}}
                            @if ($course->thumbnail_small_url)
                                <img src="{{ asset($course->thumbnail_small_url) }}" alt=""
                                     class="h-16 w-auto max-w-28 rounded-xl object-contain bg-slate-50 shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-xl bg-brand-grad grid place-items-center text-white text-2xl shrink-0">
                                    <i class="ti ti-book"></i>
                                </div>
                            @endif
                            {{-- Title + meta --}}
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold truncate group-hover:text-brand-600 transition">{{ $course->title }}</h4>
                                <p class="text-xs text-slate-400 mt-0.5 flex flex-wrap gap-x-3 gap-y-1">
                                    <span class="inline-flex items-center gap-1"><i class="ti ti-clock"></i>{{ $course->duration_weeks }} {{ __('weeks') }}</span>
                                    @if ($enrollment->expires_at)
                                        <span class="inline-flex items-center gap-1"><i class="ti ti-calendar"></i>{{ __('Expires') }} {{ $enrollment->expires_at->format('d M') }}</span>
                                    @endif
                                </p>
                                <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden max-w-xs">
                                    <div class="h-full rounded-full bg-brand-grad origin-left animate-grow-x" style="width: {{ $p }}%"></div>
                                </div>
                            </div>
                            {{-- Progress ring --}}
                            <div class="relative w-14 h-14 shrink-0">
                                <svg class="w-14 h-14 -rotate-90" viewBox="0 0 48 48">
                                    <circle cx="24" cy="24" r="20" fill="none" stroke="#eef0f6" stroke-width="5"/>
                                    <circle cx="24" cy="24" r="20" fill="none" stroke="#6d5efc" stroke-width="5"
                                            stroke-linecap="round" stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $dash }}"
                                            class="animate-ring" style="--ring-c: {{ $circ }}"/>
                                </svg>
                                <span class="absolute inset-0 grid place-items-center text-xs font-bold text-ink">{{ $p }}%</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ═══════════════ COURSE MODULES — one card per course ═══════════════ --}}
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold">{{ __('Course Modules') }}</h3>
                <span class="text-xs text-slate-400">{{ __(':n modules', ['n' => $totalModules]) }}</span>
            </div>

            @forelse ($enrollments as $enrollment)
                @php $course = $enrollment->course; @endphp
                {{-- Separate modules card for each enrolled course --}}
                <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 overflow-hidden mb-5 last:mb-0 animate-fade-up"
                     style="animation-delay: {{ $loop->index * 90 }}ms">
                    {{-- Card header: course title + module count --}}
                    <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100">
                        <a href="{{ route('student.portal.courses.show', $enrollment->course_id) }}"
                           class="flex items-center gap-3 min-w-0 group">
                            <span class="grid place-items-center w-10 h-10 rounded-xl bg-brand-grad text-white text-lg shrink-0">
                                <i class="ti ti-book"></i>
                            </span>
                            <span class="font-bold truncate group-hover:text-brand-600 transition">{{ $course->title }}</span>
                        </a>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 shrink-0">
                            {{ __(':n modules', ['n' => $course->modules->count()]) }}
                        </span>
                    </div>

                    {{-- Modules table for this course --}}
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                                    <th class="px-5 py-3 font-semibold text-center w-10">#</th>
                                    <th class="px-5 py-3 font-semibold">{{ __('Module') }}</th>
                                    <th class="px-5 py-3 font-semibold">{{ __('Kind') }}</th>
                                    <th class="px-5 py-3 font-semibold">{{ __('Summary') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($course->modules as $module)
                                    @php [$kindLabel, $kindTone] = $kindMeta($module->kind); @endphp
                                    <tr class="border-b border-slate-50 last:border-0 hover:bg-slate-50/60 transition">
                                        <td class="px-5 py-3 align-top text-center text-slate-400 tabular-nums">{{ $module->position }}</td>
                                        <td class="px-5 py-3 align-top font-semibold">{{ $module->title }}</td>
                                        <td class="px-5 py-3 align-top">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $kindTone }}">{{ $kindLabel }}</span>
                                        </td>
                                        <td class="px-5 py-3 align-top text-slate-500 max-w-xs">{{ Str::limit($module->summary, 90) ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-slate-400">
                                            <i class="ti ti-list text-2xl"></i>
                                            <p class="text-sm mt-1">{{ __('No modules in this course yet') }}</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 py-12 text-center text-slate-400">
                    <i class="ti ti-list text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No course modules yet') }}</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- ═══════════════════ RIGHT RAIL ═══════════════════ --}}
    <div class="space-y-6">

        {{-- Profile card --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 text-center animate-fade-up" style="animation-delay: 120ms">
            <img src="{{ $user && $user->avatar ? asset($user->avatar) : asset('img/default-avatar.jpg') }}"
                 alt="{{ $user->name }}" class="w-20 h-20 rounded-2xl object-cover mx-auto mb-3 ring-4 ring-brand-50">
            <h4 class="font-bold">{{ $user->name }}</h4>
            <p class="text-xs text-slate-400 mb-4">{{ $user->email }}</p>
            <div class="grid grid-cols-2 gap-3 text-left">
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-[11px] text-slate-400 uppercase tracking-wide">{{ __('Enroll No.') }}</p>
                    <p class="font-semibold text-sm truncate">{{ $user->enrollment_number ?? '—' }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-[11px] text-slate-400 uppercase tracking-wide">{{ __('Status') }}</p>
                    <p class="font-semibold text-sm">
                        <span class="inline-flex items-center gap-1 {{ $user->status === 1 ? 'text-emerald-600' : 'text-rose-600' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $user->status === 1 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            {{ $user->status === 1 ? __('Active') : __('Inactive') }}
                        </span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Overall progress donut --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 200ms">
            <h4 class="font-bold mb-4">{{ __('Overall Progress') }}</h4>
            <div class="flex items-center gap-5">
                @php $ocirc = 219.9; $odash = $ocirc - ($ocirc * $avgProgress / 100); @endphp
                <div class="relative w-24 h-24 shrink-0">
                    <svg class="w-24 h-24 -rotate-90" viewBox="0 0 80 80">
                        <circle cx="40" cy="40" r="35" fill="none" stroke="#eef0f6" stroke-width="8"/>
                        <circle cx="40" cy="40" r="35" fill="none" stroke="url(#g)" stroke-width="8"
                                stroke-linecap="round" stroke-dasharray="{{ $ocirc }}" stroke-dashoffset="{{ $odash }}"
                                class="animate-ring" style="--ring-c: {{ $ocirc }}"/>
                        <defs>
                            <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#6d5efc"/><stop offset="100%" stop-color="#ff6b9d"/>
                            </linearGradient>
                        </defs>
                    </svg>
                    <span class="absolute inset-0 grid place-items-center text-xl font-extrabold">{{ $avgProgress }}%</span>
                </div>
                <div class="space-y-2 text-sm flex-1">
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('Enrolled') }}</span><span class="font-semibold">{{ $activeCount }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('Completed') }}</span><span class="font-semibold">{{ $completed }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">{{ __('In progress') }}</span><span class="font-semibold">{{ $activeCount - $completed }}</span></div>
                </div>
            </div>
        </div>

        {{-- Upcoming deadlines --}}
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm shadow-slate-200/40 p-6 animate-fade-up" style="animation-delay: 280ms">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold">{{ __('Upcoming') }}</h4>
                <i class="ti ti-calendar-event text-slate-300 text-xl"></i>
            </div>
            @forelse ($deadlines as $d)
                @php $days = (int) ceil(now()->diffInDays($d->expires_at, false)); @endphp
                <div class="flex items-center gap-3 py-2.5 {{ ! $loop->last ? 'border-b border-slate-100' : '' }}">
                    <div class="grid place-items-center w-10 h-10 rounded-xl shrink-0
                                {{ $days <= 7 ? 'bg-rose-50 text-rose-600' : 'bg-brand-50 text-brand-600' }}">
                        <i class="ti ti-alarm"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold truncate">{{ $d->course->title }}</p>
                        <p class="text-xs text-slate-400">{{ __('Access ends') }} {{ $d->expires_at->format('d M Y') }}</p>
                    </div>
                    <span class="text-xs font-semibold px-2 py-1 rounded-full {{ $days <= 7 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }}">
                        {{ $days }}{{ __('d') }}
                    </span>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400">
                    <i class="ti ti-calendar text-3xl"></i>
                    <p class="text-sm mt-2">{{ __('No upcoming deadlines') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

@endsection
