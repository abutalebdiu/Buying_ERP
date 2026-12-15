{{-- Files shown in the portal for one record. $files: attachments already filtered by Portal::files(). --}}
@if (count($files))
    <ul class="list-unstyled mb-0 small">
        @foreach ($files as $f)
            <li class="d-flex align-items-center gap-2 py-1">
                <i class="bi {{ $f->isImage() ? 'bi-image' : ($f->extension() === 'pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark') }}"></i>
                <a href="{{ route('user.portal.file', $f->id) }}" target="_blank" rel="noopener">{{ $f->file_name }}</a>
                <span class="text-muted">{{ __($f->category ?: 'Document') }} · {{ showDateTime($f->created_at, 'd M Y') }}</span>
            </li>
        @endforeach
    </ul>
@else
    <p class="text-muted small mb-0">{{ $empty ?? __('No files yet.') }}</p>
@endif
