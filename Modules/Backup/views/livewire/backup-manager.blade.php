<div wire:key="backup-manager">

    @if ($notice)
        <div class="alert alert-success alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-check"></i>
            <div>{{ $notice }}</div>
            <button type="button" class="btn-close" wire:click="$set('notice', null)"></button>
        </div>
    @endif

    @if ($error)
        <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2 py-2" role="alert">
            <i class="ti ti-alert-triangle"></i>
            <div>{{ $error }}</div>
            <button type="button" class="btn-close" wire:click="$set('error', null)"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0 d-flex align-items-center">
                <i class="ti ti-archive me-2"></i>{{ __('Backup') }}
            </h5>

            @can('add_backups')
                <button type="button" class="btn btn-primary d-flex align-items-center"
                        wire:click="createBackup"
                        wire:loading.attr="disabled" wire:target="createBackup"
                        @disabled($this->running)>
                    <span wire:loading.remove wire:target="createBackup" class="d-flex align-items-center">
                        <i class="ti ti-circle-plus me-2"></i>{{ __('Create Backup') }}
                    </span>
                    <span wire:loading wire:target="createBackup" class="d-flex align-items-center">
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                        {{ __('Queuing…') }}
                    </span>
                </button>
            @endcan
        </div>

        <div class="card-body">
            {{-- Progress / last-result banner. While a backup is queued or running,
                 wire:poll refreshes this component every 5s so the spinner clears and
                 the new file appears without a manual reload. --}}
            @if ($this->running)
                <div wire:poll.5s class="alert alert-info d-flex align-items-center gap-2" role="status">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <div>{{ __('Backup in progress… this page updates automatically when it finishes.') }}</div>
                </div>
            @elseif ($this->lastResult)
                <div class="alert {{ $this->lastResult['ok'] ? 'alert-success' : 'alert-danger' }} d-flex align-items-center gap-2"
                     role="status">
                    <i class="ti {{ $this->lastResult['ok'] ? 'ti-circle-check' : 'ti-alert-triangle' }}"></i>
                    <div>
                        {{ $this->lastResult['message'] }}
                        <small class="text-muted">— {{ \Carbon\Carbon::parse($this->lastResult['at'])->diffForHumans() }}</small>
                    </div>
                </div>
            @endif

            <div class="row mt-2">
                <div class="col">
                    @if (count($this->backups))
                        <div class="table-responsive">
                            <table class="table-bordered table-hover table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>@lang('File')</th>
                                        <th>@lang('Size')</th>
                                        <th>@lang('Date')</th>
                                        <th>@lang('Age')</th>
                                        <th class="text-end">@lang('Action')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($this->backups as $key => $backup)
                                        <tr wire:key="backup-{{ $backup['file_name'] }}">
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $backup['file_name'] }}</td>
                                            <td>{{ $backup['file_size'] }}</td>
                                            <td>{{ $backup['date_created'] }}</td>
                                            <td>{{ $backup['date_ago'] }}</td>
                                            <td class="text-end">
                                                <a href="{{ route('backend.backups.download', $backup['file_name']) }}"
                                                   class="btn btn-primary btn-sm m-1" title="@lang('Download File')">
                                                    <i class="ti ti-cloud-download"></i>&nbsp;@lang('Download')
                                                </a>

                                                @can('delete_backups')
                                                    <button type="button" class="btn btn-danger btn-sm m-1"
                                                            wire:click="deleteBackup('{{ $backup['file_name'] }}')"
                                                            wire:confirm="@lang('Delete this backup file?')"
                                                            title="@lang('Delete File')">
                                                        <i class="ti ti-trash"></i>&nbsp;@lang('Delete')
                                                    </button>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <p class="mb-0">@lang('No backup has been created yet!')</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
