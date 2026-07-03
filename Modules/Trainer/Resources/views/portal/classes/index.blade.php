@extends('backend.layouts.app')

@section('title', __('Theory Classes'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Theory Classes')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-calendar-event">{{ __('Theory Classes') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="card">
    <x-backend.section-header :title="__('Theory Classes')" icon="ti ti-calendar-event">
        <a href="{{ route('trainer.classes.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
            <i class="ti ti-plus"></i>{{ __('Schedule Class') }}
        </a>
    </x-backend.section-header>

    <div class="card-body">
        {{-- Upcoming --}}
        <h6 class="text-muted text-uppercase small mb-2"><i class="ti ti-clock me-1"></i>{{ __('Upcoming') }}</h6>
        @include('trainer::portal.classes.partials.table', ['rows' => $upcoming, 'empty' => __('No upcoming classes. Schedule one to get started.')])

        {{-- Past / completed --}}
        <h6 class="text-muted text-uppercase small mt-4 mb-2"><i class="ti ti-history me-1"></i>{{ __('Past & Completed') }}</h6>
        @include('trainer::portal.classes.partials.table', ['rows' => $past, 'empty' => __('No past classes yet.')])
    </div>
</div>
@endsection
