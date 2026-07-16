@extends('backend.layouts.app')

@section('title', __('course::text.manage_questions'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('course::text.manage_questions')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item route="{{ route('backend.courses.show', $course->id) }}">{{ $course->title }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-list-numbers">{{ $quiz->title }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
    {{-- Question bank — Vue island (migrated off Livewire). See
         resources/js/backend/quiz-questions + QuizQuestionsController. --}}
    <div id="quiz-questions-app">
        <script type="application/json" id="quiz-questions-data">
            @json($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)
        </script>
        <div class="card mt-3">
            <div class="card-body text-center text-muted py-5">
                <i class="ti ti-loader-2"></i>
                <div class="mt-2">{{ __('Loading…') }}</div>
            </div>
        </div>
    </div>
@endsection

@push('after-scripts')
    @vite('resources/js/backend/quiz-questions/main.js')
@endpush

@push('after-styles')
    <style>
        .qbank-hero { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #db2777 100%); border: 0; }
        .qbank-num { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: #eef2ff; color: #4f46e5; font-weight: 700; }
        .qbank-item { transition: box-shadow .15s ease, border-color .15s ease; }
        .qbank-item:hover { border-color: #c7d2fe !important; box-shadow: 0 2px 10px rgba(79, 70, 229, .08); }
        .qbank-opt { border: 1px solid #f1f1f4; background: #fafafb; }
        .qbank-opt--correct { border-color: #bbf7d0; background: #f0fdf4; }
        .qbank-opt__letter { width: 24px; height: 24px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-weight: 700; font-size: .75rem; }
        .min-w-0 { min-width: 0; }

        /* Fixed right-edge "Switch Assessment Test" tab (vertically centred).
           z-index sits below the offcanvas backdrop (1040) so the panel covers
           the tab when open. */
        .qbank-switcher.qbank-switcher__btn {
            position: fixed;
            top: 46%;
            right: 0;
            transform: translateY(-50%);
            z-index: 1039;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .4rem;
            padding: .85rem .5rem;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            box-shadow: 0 8px 24px rgba(79, 70, 229, .35);
            width: 47px;
        }
        .qbank-switcher__btn > i { font-size: 1.15rem; }

        /* Back-to-top floating button (bottom-right corner). */
        .qbank-to-top {
            position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 1039;
            width: 44px; height: 44px; padding: 0; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .25);
        }
        .qbank-to-top > i { font-size: 1.2rem; }
    </style>
@endpush
