@extends('admin.layouts.master')

@section('content')
    @include('admin.partials.topnav')

    @include('admin.partials.sidenav')


    <main class="page-content">
        {{-- The old breadcrumb block was commented out, and it took
             @stack('breadcrumb-plugins') with it. 27 screens push their main
             action in there — "Add New" on roles and languages, "Mark All as
             Read", "Import", "Send Email", the back-to-list links — and every
             one of those buttons had simply stopped appearing.

             The duplicated page title is still gone; only the actions come
             back, right-aligned above the panel. The wrapper collapses to
             nothing when a screen pushes nothing, so pages that never used it
             are unchanged. --}}
        @php
            // The panel is rendered FIRST and held, because most screens write
            // their @push('breadcrumb-plugins') inside @section('panel') — and
            // a stack can only contain what has already been pushed when it is
            // written out. Rendering the panel here, printing the toolbar, then
            // printing the panel, gets the buttons above the content and still
            // catches every push.
            $panelContent = $__env->yieldContent('panel') . $__env->yieldContent('content');
        @endphp

        <div class="flex-wrap gap-2 mb-3 d-flex justify-content-end align-items-center breadcrumb-plugins">
            @stack('breadcrumb-plugins')
        </div>

        {!! $panelContent !!}
    </main>

    {{-- One delete form for the whole back office.

         Four list screens called a deleteItem() that was never defined
         anywhere, so their Delete button raised a ReferenceError and did
         nothing. This posts a real DELETE, with CSRF, to whichever URL the
         button hands over — so no destructive action travels over a GET link
         that a crawler or a link prefetch could follow. --}}
    <form method="POST" id="globalDeleteForm" class="d-none">
        @csrf
        @method('DELETE')
    </form>
@endsection

@push('script')
    <script>
        function confirmDelete(url, message) {
            if (!window.confirm(message || '@lang('Are you sure you want to delete this?')')) {
                return false;
            }

            const form = document.getElementById('globalDeleteForm');
            form.setAttribute('action', url);
            form.submit();

            return false;
        }
    </script>
@endpush
