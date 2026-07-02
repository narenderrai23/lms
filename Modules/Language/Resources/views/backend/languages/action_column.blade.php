{{-- Row actions for the languages DataTable: edit, view, delete. --}}
<div class="text-end">
    @can('edit_languages')
        <a class="btn btn-outline-primary btn-sm m-1"
           href="{{ route('backend.languages.edit', $row->id) }}"
           title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">
            <i class="ti ti-pencil" aria-hidden="true"></i>
        </a>
    @endcan

    <a class="btn btn-info btn-sm m-1"
       href="{{ route('backend.languages.show', $row->id) }}"
       title="{{ __('Show') }}" aria-label="{{ __('Show') }}">
        <i class="ti ti-eye" aria-hidden="true"></i>
    </a>

    @can('delete_languages')
        <form action="{{ route('backend.languages.destroy', $row->id) }}" method="POST" class="d-inline"
              onsubmit="return confirm('{{ __('language::text.confirm_delete') }}');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm m-1"
                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                <i class="ti ti-trash" aria-hidden="true"></i>
            </button>
        </form>
    @endcan
</div>
