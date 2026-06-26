@extends('backend.layouts.app')

@section('title', 'Trainer Dashboard')

@section('content')
@php
    $user = Auth::guard('trainer')->user();
    $user->loadMissing('centers');
@endphp
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="ti ti-presentation me-2"></i>Trainer Dashboard
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-1">Welcome, <strong>{{ $user->name }}</strong></p>
                    <p class="text-muted mb-3">{{ $user->email }}</p>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="border rounded p-3">
                                <small class="text-muted d-block">Specialization</small>
                                <strong>{{ $user->specialization ?? '—' }}</strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="border rounded p-3">
                                <small class="text-muted d-block">Qualification</small>
                                <strong>{{ $user->qualification ?? '—' }}</strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="border rounded p-3">
                                <small class="text-muted d-block">Experience</small>
                                <strong>{{ $user->experience_years ?? '—' }} years</strong>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="border rounded p-3">
                                <small class="text-muted d-block">Status</small>
                                <span class="badge bg-{{ $user->status === 1 ? 'success' : 'danger' }}">
                                    {{ $user->status === 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Assigned centers --}}
                    <div class="border rounded p-3 mt-3">
                        <small class="text-muted d-block mb-2">My Centers</small>
                        @forelse ($user->centers as $center)
                            <span class="badge bg-success-subtle text-success me-1 mb-1">
                                {{ $center->name }}@if($center->code) ({{ $center->code }})@endif
                            </span>
                        @empty
                            <span class="text-muted">No centers assigned yet.</span>
                        @endforelse
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
