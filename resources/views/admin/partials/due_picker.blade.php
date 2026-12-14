{{--
    Expects: $name, $label, $options (collection of [id, text, left]), $selected
    Choosing a row fills the amount with what is left to pay on it.
--}}
<x-form-field :label="$label" :name="$name" required width="col-12">
    <select name="{{ $name }}" id="{{ $name }}" class="form-select select2 js-due-picker" required>
        <option value="">@lang('Select')</option>
        @foreach ($options as $option)
            <option value="{{ $option['id'] }}" data-left="{{ number_format($option['left'], 2, '.', '') }}"
                @selected((string) old($name, $selected ?? null) === (string) $option['id'])>
                {{ $option['text'] }} — @lang('Due') {{ number_format($option['left'], 2) }}
            </option>
        @endforeach
    </select>
    @if (count($options) === 0)
        <small class="text-danger">@lang('There is nothing left to pay.')</small>
    @endif
</x-form-field>

@once
    @push('script')
        <script>
            $(document).on('change', '.js-due-picker', function () {
                var left = $(this).find(':selected').data('left');
                $(this).closest('form').find('[name=amount]').val(left === undefined ? '' : left);
            });
        </script>
    @endpush
@endonce
