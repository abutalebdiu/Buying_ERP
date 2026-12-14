<div class="modal fade" id="formGenerateModal">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">@lang('Generate Form')</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form class="{{ $formClassName ?? 'generate-form' }}">
            @csrf
              <div class="modal-body">
                <input type="hidden" name="update_id" value="">
                <div class="mb-3 form-group">
                    <label class="form-label" for="form_type">@lang('Form Type')</label>
                    <select id="form_type" name="form_type" class="form-control" required>
                        <option value="">@lang('Select One')</option>
                        <option value="text">@lang('Text')</option>
                        <option value="textarea">@lang('Textarea')</option>
                        <option value="select">@lang('Select')</option>
                        <option value="checkbox">@lang('Checkbox')</option>
                        <option value="radio">@lang('Radio')</option>
                        <option value="file">@lang('File')</option>
                    </select>
                </div>
                <div class="mb-3 form-group">
                    <label class="form-label" for="is_required">@lang('Is Required')</label>
                    <select id="is_required" name="is_required" class="form-control" required>
                        <option value="">@lang('Select One')</option>
                        <option value="required">@lang('Required')</option>
                        <option value="optional">@lang('Optional')</option>
                    </select>
                </div>
                <div class="mb-3 form-group">
                    <label class="form-label" for="form_label">@lang('Form Label')</label>
                    <input id="form_label" type="text" name="form_label" class="form-control" required>
                </div>
                <div class="mb-3 form-group extra_area">

                </div>
              </div>
              <div class="modal-footer">
                  <button type="submit" class="btn btn-primary w-100 h-45 generatorSubmit">@lang('Add')</button>
              </div>
          </form>
      </div>
    </div>
</div>


@push('script-lib')
<script src="{{ asset('assets/global/js/form_generator.js') }}"></script>
@endpush
