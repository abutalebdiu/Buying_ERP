{{-- Expects: $items. select2 itself is already loaded by the admin master layout. --}}
@push('style')
    <style>
        .document-items input[type=number] { min-width: 90px; }
        .term-row.term-off input[type=text],
        .term-row.term-off textarea { opacity: .55; }
        .document-items .item-remove { width: 36px; height: 36px; padding: 0; }
        .party-option small { display: block; opacity: .75; }
    </style>
@endpush

@push('script')
    <template id="termTemplate">
        @include('admin.orders.documents.term_row', ['field' => '__field__', 'i' => '__i__', 'row' => ['id' => null, 'title' => '', 'body' => '', 'on' => true]])
    </template>
    <script>
        window.documentItems = @json($items);
    </script>
    <script src="{{ asset('assets/admin/js/document-form.js') }}?v={{ filemtime(public_path('assets/admin/js/document-form.js')) }}"></script>
@endpush
