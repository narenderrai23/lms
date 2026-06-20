@push("before-styles")
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
@endpush

@push("after-scripts")
    <script src="{{ asset('assets/js/select2.min.js') }}"></script>
    {{-- Project select2 AJAX initialiser (.select2-ajax[data-url]). --}}
    <script src="{{ asset('assets/js/select2-init.js') }}"></script>

    <script>
        // Initialise all select2 elements with the .select2 class.
        // Select 2
        if ($('.select2').length > 0) {
            $(".select2").select2();
        }

        if ($('.select').length > 0) {
            $('.select').select2({
                minimumResultsForSearch: -1,
                width: '100%'
            });
        }

        // Select Image

        if ($('.select-img').length > 0) {
            function formatState (state) {
            if (!state.id) { return state.text; }
            var $state = $(
                '<span><img src="' + $(state.element).attr('data-image') + '" class="img-flag" / " width="16px"> ' + state.text + '</span>'
            );
            return $state;
            };
            $('.select-img').select2({
                minimumResultsForSearch: Infinity,
                templateResult: formatState,
                templateSelection: formatState
            });
        }
    </script>
@endpush
