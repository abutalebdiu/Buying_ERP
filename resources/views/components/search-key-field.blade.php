@props(['placeholder' => 'Search...', 'btn' => 'btn-primary'])
<div class="input-group w-auto flex-fill">
    {{-- aria-label rather than a visible one: the placeholder is the design,
         but a placeholder is not a label and disappears as soon as you type. --}}
    <input type="search" name="search" class="form-control" id="listSearch"
        aria-label="{{ __($placeholder) }}" placeholder="{{ __($placeholder) }}"
        value="{{ request()->search }}">
    <button class="btn btn-primary {{ $btn }}" type="submit"><i class="la la-search"></i></button>
</div>
