@extends('student::portal.layouts.app')

@section('title', __('Search') . ($q !== '' ? ' — ' . $q : ''))

{{-- Student portal search results (student.portal.search). --}}

@section('content')

    <div class="lms-page-head">
        <h1>{{ __('Search') }}</h1>
    </div>

    {{-- Search box (also usable directly on this page) --}}
    <form action="{{ route('student.portal.search') }}" method="GET" class="mb-6">
        <label class="flex items-center gap-2 max-w-xl px-4 py-2.5 rounded-full bg-white border border-slate-200 focus-within:border-brand-100 shadow-sm">
            <i class="ti ti-search text-slate-400"></i>
            <input type="text" name="q" value="{{ $q }}" autofocus
                   placeholder="{{ __('Search your courses and lessons...') }}"
                   class="flex-1 bg-transparent outline-none text-sm text-ink placeholder:text-slate-400">
            <button type="submit" class="text-xs font-semibold text-brand-600 hover:text-brand-700">{{ __('Search') }}</button>
        </label>
    </form>

    @if ($q === '')
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm py-14 text-center text-slate-400">
            <i class="ti ti-search text-5xl text-slate-300"></i>
            <p class="mt-3">{{ __('Type at least 2 characters to search your courses and lessons.') }}</p>
        </div>
    @elseif ($courses->isEmpty() && $lessons->isEmpty())
        <div class="rounded-3xl bg-white border border-slate-100 shadow-sm py-14 text-center">
            <i class="ti ti-mood-empty text-5xl text-slate-300"></i>
            <h5 class="mt-3 font-semibold text-lg">{{ __('No matches for ":q"', ['q' => $q]) }}</h5>
            <p class="text-slate-500">{{ __('Try a different word from a course or lesson title.') }}</p>
        </div>
    @else
        @if ($courses->isNotEmpty())
            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-400 mb-3">{{ __('Courses') }} ({{ $courses->count() }})</h3>
            <div class="space-y-2 mb-8">
                @foreach ($courses as $c)
                    <a href="{{ $c['url'] }}"
                       class="group flex items-center gap-3 p-4 rounded-2xl bg-white border border-slate-100 shadow-sm hover:border-brand-100 hover:shadow-md transition">
                        <span class="grid place-items-center w-10 h-10 rounded-xl bg-brand-grad text-white text-lg shrink-0">
                            <i class="ti ti-book"></i>
                        </span>
                        <span class="font-semibold min-w-0 truncate group-hover:text-brand-600 transition">{{ $c['title'] }}</span>
                        <i class="ti ti-arrow-right ml-auto text-slate-300 group-hover:text-brand-600 transition"></i>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($lessons->isNotEmpty())
            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-400 mb-3">{{ __('Lessons') }} ({{ $lessons->count() }})</h3>
            <div class="space-y-2">
                @foreach ($lessons as $l)
                    <a href="{{ $l['url'] }}"
                       class="group flex items-center gap-3 p-4 rounded-2xl bg-white border border-slate-100 shadow-sm hover:border-brand-100 hover:shadow-md transition">
                        <span class="grid place-items-center w-10 h-10 rounded-xl bg-brand-50 text-brand-600 text-lg shrink-0">
                            <i class="{{ $l['icon'] }}"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block font-semibold truncate group-hover:text-brand-600 transition">{{ $l['title'] }}</span>
                            <span class="block text-xs text-slate-400 truncate">{{ $l['course'] }} · {{ $l['module'] }} · {{ $l['type'] }}</span>
                        </span>
                        <i class="ti ti-arrow-right ml-auto text-slate-300 group-hover:text-brand-600 transition shrink-0"></i>
                    </a>
                @endforeach
            </div>
        @endif
    @endif
@endsection
