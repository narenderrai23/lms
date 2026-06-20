@push("before-styles")
    <link rel="stylesheet" href="{{ asset('assets/plugins/flatpickr/flatpickr.min.css') }}" />
@endpush

@push("after-scripts")
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Initialise every .flatpickr input. The real value stays in Y-m-d
        // (server format); altInput shows a friendlier "d M Y" to the user.
        if (typeof flatpickr !== 'undefined' && document.querySelector('.flatpickr')) {
            flatpickr('.flatpickr', {
                allowInput: true,
                altInput: true,
                altFormat: 'd M Y',
                dateFormat: 'Y-m-d',
            });
        }
    </script>
@endpush
