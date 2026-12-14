{{-- select2's CSS and JS come from the admin layout, which loads them on any screen that mentions
     select2 (and this include does). They used to be pushed here a second time. --}}
@push('script')
    <script>
        $(document).ready(function() {
            $('.select2').select2();
        });
    </script>
@endpush
