{{-- Overall note and the document's own terms. Expects: $note, $terms --}}
@if (filled($note))
    <div style="margin-top:15px;font-size:12px">
        <strong>NOTE:</strong> {!! nl2br(e($note)) !!}
    </div>
@endif

@if (!empty($terms))
    <div class="payment-terms" style="margin-top:20px">
        <table border="1">
            <tbody>
                <tr>
                    <th colspan="2" style="text-align: left;padding:2px 6px">TERMS &amp; CONDITIONS</th>
                </tr>
                @foreach ($terms as $term)
                    <tr>
                        @if (filled($term['title']))
                            <td style="width:22%;padding:2px 6px;vertical-align:top">{{ $term['title'] }}</td>
                            <td style="padding:2px 6px">{!! nl2br(e($term['body'])) !!}</td>
                        @else
                            <td colspan="2" style="padding:2px 6px">{!! nl2br(e($term['body'])) !!}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
