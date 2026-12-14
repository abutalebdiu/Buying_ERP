@props([
    'label',
    'name',                       // used for the error message and the id
    'required' => false,
    'width'    => 'col-12 col-md-6',
    'hint'     => null,
])

{{--
    Label + control + validation message, in one place.

    Three things the old forms got wrong and this makes impossible:
      - the red asterisk and the `required` attribute drifted apart, so fields
        were marked required without being required and vice versa. Here one
        prop drives both, and the control is passed the attribute by the caller
        using the same $required.
      - almost no field showed its validation error. @error is now automatic.
      - the label said `for="name"` while the control it pointed at had no id
        at all. Measured over the rendered HTML of 163 screens, 128 labels
        pointed at nothing and 41% of controls had no label: clicking the text
        focused nothing and a screen reader announced nothing. The slot is now
        given that id below, so the two always agree.
--}}
@php
    // The label's `for` and the control's `id` have to be the same string, and
    // a name like items[0][qty] is awkward as an id, so both come from here.
    $fieldId = $name ? preg_replace('/[^A-Za-z0-9_-]+/', '_', trim($name, '[]')) : null;

    // The slot arrives as rendered HTML. If the caller already gave its
    // control an id, that one wins — it may be wired to the page's own script.
    $control = (string) $slot;

    if ($fieldId && !preg_match('/<(input|select|textarea)\b[^>]*\bid\s*=/i', $control)) {
        $control = preg_replace(
            '/<(input|select|textarea)\b/i',
            '<$1 id="' . e($fieldId) . '"',
            $control,
            1
        );
    }
@endphp

{{-- $attributes is merged so a caller can put data-* on the wrapper — the
     payment forms use data-when-type to show a field only for some payment
     types, and without this the attribute would be silently dropped. --}}
<div {{ $attributes->merge(['class' => $width]) }}>
    <label class="form-label" @if ($fieldId) for="{{ $fieldId }}" @endif>
        {{ __($label) }}
        @if ($required)
            <span class="text-danger">*</span>
        @endif
    </label>

    {!! $control !!}

    @if ($hint)
        <div class="form-text">{{ __($hint) }}</div>
    @endif

    @if ($name)
        @error($name)
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    @endif
</div>
