<div class="xs-faq">
    @foreach($faqs as $i => $faq)
        <details @if($i === 0) open @endif>
            <summary>{{ $faq['question'] }}<i class="bi bi-plus-lg"></i></summary>
            <p>{!! nl2br(e($faq['answer'])) !!}</p>
        </details>
    @endforeach
</div>
