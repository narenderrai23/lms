@extends('backend.layouts.app')

@section('title', __('My Centers'))

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('My Centers')">
        <x-backend.breadcrumb-item route="{{ route('trainer.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-building-community">{{ __('My Centers') }}</x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')
<div class="container-fluid">

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h4 class="mb-1"><i class="ti ti-building-community me-2 text-warning"></i>{{ __('My Centers') }}</h4>
            <p class="text-muted mb-0">{{ __('The centers you are assigned to.') }}</p>
        </div>
        <span class="badge bg-primary-subtle text-primary fs-6">{{ $centers->count() }} {{ __('centers') }}</span>
    </div>

    @if ($centers->isEmpty())
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="ti ti-building-off fs-1 d-block mb-2 opacity-50"></i>
                <p class="mb-0">{{ __('You are not assigned to any center yet. Please contact the administrator.') }}</p>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($centers as $center)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <span class="avatar avatar-lg rounded bg-warning-subtle text-warning"><i class="ti ti-building fs-3"></i></span>
                                <div class="flex-grow-1">
                                    <h5 class="mb-1">{{ $center->name }}</h5>
                                    <div>
                                        @if ($center->code)<span class="badge bg-secondary-subtle text-secondary">{{ $center->code }}</span>@endif
                                        <span class="badge bg-{{ $center->status === 1 ? 'success' : 'secondary' }}-subtle text-{{ $center->status === 1 ? 'success' : 'secondary' }}">
                                            {{ $center->status === 1 ? __('Active') : __('Inactive') }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <ul class="list-unstyled text-muted small mb-3">
                                @if ($center->city || $center->state)
                                    <li class="mb-1"><i class="ti ti-map-pin me-2"></i>{{ collect([$center->city, $center->state?->name])->filter()->join(', ') }}</li>
                                @endif
                                @if ($center->address)
                                    <li class="mb-1"><i class="ti ti-map-2 me-2"></i>{{ $center->address }}</li>
                                @endif
                                @if ($center->mobile)
                                    <li class="mb-1"><i class="ti ti-phone me-2"></i>{{ $center->mobile }}</li>
                                @endif
                                @if ($center->email)
                                    <li class="mb-1"><i class="ti ti-mail me-2"></i>{{ $center->email }}</li>
                                @endif
                            </ul>

                            <div class="row text-center g-2">
                                <div class="col-4">
                                    <div class="border rounded p-2">
                                        <div class="h5 mb-0">{{ $center->students_count }}</div>
                                        <small class="text-muted">{{ __('Students') }}</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border rounded p-2">
                                        <div class="h5 mb-0">{{ $center->batches_count }}</div>
                                        <small class="text-muted">{{ __('Batches') }}</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="border rounded p-2">
                                        <div class="h5 mb-0">{{ $center->trainers_count }}</div>
                                        <small class="text-muted">{{ __('Trainers') }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if ($center->students_count > 0)
                            <div class="card-footer bg-transparent">
                                <a href="{{ route('trainer.students.index', ['center' => $center->id]) }}" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="ti ti-users me-1"></i>{{ __('View students') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
