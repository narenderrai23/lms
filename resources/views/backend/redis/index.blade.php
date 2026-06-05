@extends('backend.layouts.app')

@section('title')
    {{ __('Redis Management') }}
@endsection

@section('breadcrumbs')
    <x-backend.breadcrumbs :title="__('Redis Management')">
        <x-backend.breadcrumb-item route="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</x-backend.breadcrumb-item>
        <x-backend.breadcrumb-item type="active" icon="ti ti-database">
            {{ __('Redis Management') }}
        </x-backend.breadcrumb-item>
    </x-backend.breadcrumbs>
@endsection

@section('content')

    @if($error)
        <div class="alert alert-danger d-flex align-items-center" role="alert">
            <i class="ti ti-plug fs-3 me-2"></i>
            <div>
                <strong>{{ __('Redis is unreachable.') }}</strong>
                <div class="small">{{ $error }}</div>
                <div class="small text-muted mt-1">
                    {{ __('Check that the Redis server is running and REDIS_HOST / REDIS_PORT are correct.') }}
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-success d-flex align-items-center py-2" role="alert">
            <i class="ti ti-plug me-2"></i>
            <div>
                {{ __('Connected') }} —
                {{ __('Redis') }} <strong>{{ $server['version'] }}</strong>
                <span class="text-muted">({{ $server['mode'] }}, {{ __('client') }}: {{ $redisClient }})</span>
            </div>
        </div>
    @endif

    {{-- ── Server metrics ───────────────────────────────────────────── --}}
    @if($server)
        <div class="row g-3 mb-2">
            @php
                $cards = [
                    ['label' => __('Uptime'),          'value' => $server['uptime'],                              'icon' => 'ti ti-clock',          'accent' => 'primary'],
                    ['label' => __('Memory Used'),     'value' => $server['used_memory_human'],                   'icon' => 'ti ti-chart-bar',      'accent' => 'info'],
                    ['label' => __('Connected Clients'),'value' => number_format($server['connected_clients']),    'icon' => 'ti ti-plug',           'accent' => 'secondary'],
                    ['label' => __('Ops / sec'),       'value' => number_format($server['ops_per_sec']),          'icon' => 'ti ti-activity',       'accent' => 'success'],
                    ['label' => __('Cache Hit Rate'),  'value' => is_null($server['hit_rate']) ? '—' : $server['hit_rate'].'%', 'icon' => 'ti ti-target', 'accent' => 'warning'],
                    ['label' => __('Evicted Keys'),    'value' => number_format($server['evicted_keys']),         'icon' => 'ti ti-trash',          'accent' => 'danger'],
                ];
            @endphp

            @foreach($cards as $card)
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card card-accent-{{ $card['accent'] }} h-100 mb-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="text-muted small">{{ $card['label'] }}</span>
                                <i class="{{ $card['icon'] }} text-{{ $card['accent'] }}"></i>
                            </div>
                            <div class="fs-4 fw-semibold mt-1">{{ $card['value'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-muted small mb-4">
            {{ __('Peak memory') }}: {{ $server['used_memory_peak_human'] }}
            · {{ __('Total commands') }}: {{ number_format($server['total_commands']) }}
            · {{ __('Keyspace') }}: {{ number_format($server['hits']) }} {{ __('hits') }} / {{ number_format($server['misses']) }} {{ __('misses') }}
            · {{ __('Eviction policy') }}: <code>{{ $server['maxmemory_policy'] }}</code>
        </div>
    @endif

    {{-- ── Logical connections / databases ──────────────────────────── --}}
    <div class="card mb-4">
        <div class="card-body">
            <x-backend.section-header>
                <i class="ti ti-stack"></i>
                {{ __('Databases') }}
                <small class="text-muted">{{ __('Key counts per logical connection') }}</small>
            </x-backend.section-header>

            <div class="table-responsive mt-3">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Connection') }}</th>
                            <th>{{ __('Role') }}</th>
                            <th class="text-center">{{ __('DB Index') }}</th>
                            <th class="text-end">{{ __('Keys') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($connections as $conn)
                            <tr>
                                <td><strong>{{ $conn['label'] }}</strong> <code class="small text-muted">{{ $conn['name'] }}</code></td>
                                <td class="text-muted small">{{ $conn['role'] }}</td>
                                <td class="text-center"><span class="badge bg-secondary">{{ $conn['database'] }}</span></td>
                                <td class="text-end">{{ is_null($conn['keys']) ? '—' : number_format($conn['keys']) }}</td>
                                <td class="text-center">
                                    @if($conn['reachable'])
                                        <span class="badge bg-success"><i class="ti ti-check"></i> {{ __('OK') }}</span>
                                    @else
                                        <span class="badge bg-danger"><i class="ti ti-x"></i> {{ __('Down') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ── Maintenance actions ──────────────────────────────────────── --}}
    <div class="card mb-4">
        <div class="card-body">
            <x-backend.section-header>
                <i class="ti ti-tool"></i>
                {{ __('Maintenance') }}
                <small class="text-muted">{{ __('Targeted operations — never a full FLUSHALL') }}</small>
            </x-backend.section-header>

            <div class="row g-3 mt-1">
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h6 class="mb-1"><i class="ti ti-activity text-primary me-1"></i> {{ __('Latency Check') }}</h6>
                        <p class="text-muted small">{{ __('Measure round-trip time to Redis with a PING.') }}</p>
                        <form action="{{ route('backend.redis.ping') }}" method="POST" class="mb-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-send"></i> {{ __('Ping') }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h6 class="mb-1"><i class="ti ti-eraser text-warning me-1"></i> {{ __('Flush Cache') }}</h6>
                        <p class="text-muted small">{{ __('Clears the application cache database only. Sessions and queue data are untouched.') }}</p>
                        <form action="{{ route('backend.redis.flush-cache') }}" method="POST" class="mb-0"
                              onsubmit="return confirm('{{ __('Flush the entire application cache?') }}');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                <i class="ti ti-eraser"></i> {{ __('Flush Cache') }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h6 class="mb-1"><i class="ti ti-logout text-danger me-1"></i> {{ __('Clear Sessions') }}</h6>
                        <p class="text-muted small">{{ __('Removes all stored sessions. Every signed-in user will be logged out.') }}</p>
                        <form action="{{ route('backend.redis.flush-sessions') }}" method="POST" class="mb-0"
                              onsubmit="return confirm('{{ __('Sign out ALL users by clearing every session?') }}');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-logout"></i> {{ __('Clear Sessions') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
