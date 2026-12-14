{{--
    Add / edit an employee. The rules shown here mirror
    Admin\HR\EmployeeController::validated(), which is what enforces them.

    Expects: $employee (null when adding), $departments, $designations, $branches, $costCenters
--}}
@php
    $value = fn (string $field, $default = '') => old($field, $employee?->$field ?? $default);
    $bad = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    $needDepartment = $departments->isNotEmpty();
    // A number saved before the rules stays acceptable until it is changed.
    $mobilePattern = '(\+?88)?01[3-9][0-9 \-]{8,12}';
    $strict = fn (string $field) => $employee && $employee->$field && !preg_match('/^(\+?88)?01[3-9]\d{8}$/', $employee->$field) ? '' : $mobilePattern;
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong><i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')</strong>
        <ul class="mb-0">
            @foreach ($errors->all() as $message)
                <li>{{ __($message) }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $employee ? route('admin.employee.update', $employee->id) : route('admin.employee.store') }}"
      method="POST" enctype="multipart/form-data" id="employeeForm" novalidate>
    @csrf
    @if ($employee) @method('PUT') @endif

    <p class="small text-muted">@lang('Fields marked') <span class="text-danger">*</span> @lang('are required.')</p>

    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-briefcase"></i> @lang('Job')</h6></div>
        <div class="card-body">
            <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="emp_id">@lang('Employee ID') <span class="text-danger">*</span></label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-hash"></i></span>
                    <input type="text" name="emp_id" id="emp_id" class="form-control {{ $bad('emp_id') }}" value="{{ $value('emp_id', '') }}" required maxlength="40" pattern="[A-Za-z0-9_\-\/]+">
                    @error('emp_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <small class="text-muted">@lang('Used to sign in to the portal. Must be unique.')</small>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="name">@lang('Name') <span class="text-danger">*</span></label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="name" id="name" class="form-control {{ $bad('name') }}" value="{{ $value('name', '') }}" required minlength="2" maxlength="100">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="designation">@lang('Designation (title)') <span class="text-danger">*</span></label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-award"></i></span>
                    <input type="text" name="designation" id="designation" class="form-control {{ $bad('designation') }}" value="{{ $value('designation', '') }}" maxlength="100">
                    @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="department_id">@lang('Department') @if ($needDepartment)<span class="text-danger">*</span>@endif</label>
                <select name="department_id" id="department_id" class="form-select {{ $bad('department_id') }}" @required($needDepartment)>
                    <option value="">@lang('Select Department')</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) $value('department_id') === (string) $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                @error('department_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="text-muted"><a href="{{ route('admin.department.index') }}">@lang('Add or edit departments')</a></small>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="designation_id">@lang('Designation from List')</label>
                <select name="designation_id" id="designation_id" class="form-select {{ $bad('designation_id') }}">
                    <option value="">@lang('Not from the list')</option>
                    @foreach ($designations as $d)
                        <option value="{{ $d->id }}" data-department="{{ $d->department_id }}" data-name="{{ $d->name }}" @selected((string) $value('designation_id') === (string) $d->id)>{{ $d->name }}{{ $d->grade ? ' (' . $d->grade . ')' : '' }}</option>
                    @endforeach
                </select>
                @error('designation_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="text-muted">@lang('Fills the title when it is blank. Shows the chosen department\'s designations.')</small>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="branch_id">@lang('Branch')</label>
                <select name="branch_id" id="branch_id" class="form-select {{ $bad('branch_id') }}">
                    <option value="">@lang('From the cost center')</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}" @selected((string) $value('branch_id') === (string) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
                @error('branch_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="cost_center_id">@lang('Budget Department (cost center)')</label>
                <select name="cost_center_id" id="cost_center_id" class="form-select {{ $bad('cost_center_id') }}">
                    <option value="">@lang('From the department')</option>
                    @foreach ($costCenters as $c)
                        <option value="{{ $c->id }}" data-branch="{{ $c->branch_id }}" @selected((string) $value('cost_center_id') === (string) $c->id)>{{ $c->code }} {{ $c->name }}</option>
                    @endforeach
                </select>
                @error('cost_center_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="text-muted">@lang('Where this person\'s pay and costs show in the budget. Must be in the branch chosen.')</small>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="joindate">@lang('Join Date')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
                    <input type="date" name="joindate" id="joindate" class="form-control {{ $bad('joindate') }}" value="{{ $value('joindate', '') }}" >
                    @error('joindate')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="position">@lang('Position')</label>
                <input type="number" name="position" id="position" class="form-control {{ $bad('position') }}" value="{{ $value('position', 1) }}" min="0" step="1">
                @error('position')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="text-muted">@lang('Order in lists')</small>
            </div>
            <input type="hidden" name="type" value="Official">
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-telephone"></i> @lang('Contact')</h6></div>
        <div class="card-body">
            <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="mobile">@lang('Mobile Number')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-phone"></i></span>
                    <input type="tel" name="mobile" id="mobile" class="form-control {{ $bad('mobile') }}" value="{{ $value('mobile', '') }}" inputmode="tel" maxlength="20" placeholder="01712345678" @if ($strict('mobile')) pattern="{{ $strict('mobile') }}" @endif>
                    @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="email">@lang('Email')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" id="email" class="form-control {{ $bad('email') }}" value="{{ $value('email', '') }}" maxlength="150">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="city">@lang('City')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-geo"></i></span>
                    <input type="text" name="city" id="city" class="form-control {{ $bad('city') }}" value="{{ $value('city', '') }}" maxlength="100">
                    @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="address">@lang('Address')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                    <input type="text" name="address" id="address" class="form-control {{ $bad('address') }}" value="{{ $value('address', '') }}" maxlength="255">
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="emergency_contact_name">@lang('Emergency Contact Person')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-person-exclamation"></i></span>
                    <input type="text" name="emergency_contact_name" id="emergency_contact_name" class="form-control {{ $bad('emergency_contact_name') }}" value="{{ $value('emergency_contact_name', '') }}" maxlength="100">
                    @error('emergency_contact_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="emergency_contact">@lang('Emergency Contact Number')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-telephone-forward"></i></span>
                    <input type="tel" name="emergency_contact" id="emergency_contact" class="form-control {{ $bad('emergency_contact') }}" value="{{ $value('emergency_contact', '') }}" inputmode="tel" maxlength="20" @if ($strict('emergency_contact')) pattern="{{ $strict('emergency_contact') }}" @endif>
                    @error('emergency_contact')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-person-vcard"></i> @lang('Personal')</h6></div>
        <div class="card-body">
            <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="father">@lang('Father Name')</label>
                <input type="text" name="father" id="father" class="form-control {{ $bad('father') }}" value="{{ $value('father', '') }}" maxlength="100">
                @error('father')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="mother">@lang('Mother Name')</label>
                <input type="text" name="mother" id="mother" class="form-control {{ $bad('mother') }}" value="{{ $value('mother', '') }}" maxlength="100">
                @error('mother')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="dob">@lang('Date of Birth')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-calendar"></i></span>
                    <input type="date" name="dob" id="dob" class="form-control {{ $bad('dob') }}" value="{{ $value('dob', '') }}" max="{{ now()->subYears(15)->toDateString() }}">
                    @error('dob')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="nid">@lang('NID Number')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-card-text"></i></span>
                    <input type="text" name="nid" id="nid" class="form-control {{ $bad('nid') }}" value="{{ $value('nid', '') }}" inputmode="numeric" maxlength="20" pattern="([0-9]{10}|[0-9]{13}|[0-9]{17})">
                    @error('nid')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <small class="text-muted">@lang('10, 13 or 17 digits')</small>
            </div>
            <div class="col-md-8">
                <label class="form-label" for="education">@lang('Education')</label>
                <textarea name="education" id="education" class="form-control {{ $bad('education') }}" rows="2" maxlength="2000">{{ $value('education') }}</textarea>
                @error('education')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-cash-coin"></i> @lang('Salary & Provident Fund')</h6></div>
        <div class="card-body">
            <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label" for="salary_allow">@lang('Salary Allow') <span class="text-danger">*</span></label>
                <select name="salary_allow" id="salary_allow" class="form-select {{ $bad('salary_allow') }}">
                    @foreach (['Yes', 'No'] as $option)
                        <option value="{{ $option }}" @selected($value('salary_allow', 'Yes') === $option)>{{ __($option) }}</option>
                    @endforeach
                </select>
                @error('salary_allow')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="salary_amount">@lang('Salary Amount')</label>
                <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-currency-exchange"></i></span>
                    <input type="number" name="salary_amount" id="salary_amount" class="form-control {{ $bad('salary_amount') }}" value="{{ $value('salary_amount', '') }}" min="0" step="0.01">
                    @error('salary_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="pf_allow">@lang('PF Allow') <span class="text-danger">*</span></label>
                <select name="pf_allow" id="pf_allow" class="form-select {{ $bad('pf_allow') }}">
                    @foreach (['Yes', 'No'] as $option)
                        <option value="{{ $option }}" @selected($value('pf_allow', 'No') === $option)>{{ __($option) }}</option>
                    @endforeach
                </select>
                @error('pf_allow')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="pf_amount">@lang('Provident Fund Amount')</label>
                <input type="number" name="pf_amount" id="pf_amount" class="form-control {{ $bad('pf_amount') }}" value="{{ $value('pf_amount', '') }}" min="0" step="0.01">
                @error('pf_amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="opening_pf_amount">@lang('Opening Provident Fund')</label>
                <input type="number" name="opening_pf_amount" id="opening_pf_amount" class="form-control {{ $bad('opening_pf_amount') }}" value="{{ $value('opening_pf_amount', '') }}" min="0" step="0.01">
                @error('opening_pf_amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="attachment">@lang('CV Attachment')</label>
                <input type="file" name="attachment" id="attachment" class="form-control {{ $bad('attachment') }}" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                @error('attachment')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="text-muted">@lang('PDF, Word or image, up to 5 MB.')
                    @if ($employee?->attachment)
                        <a href="{{ route('admin.employee.attachment', $employee) }}" target="_blank">@lang('View current file')</a>
                    @endif
                </small>
            </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-person-lock"></i> @lang('Employee Portal Login')</h6></div>
        <div class="card-body">
            <p class="small text-muted">
                @lang('Sign in at') <a href="{{ route('employee.login') }}" target="_blank">{{ route('employee.login') }}</a>
                @lang('with the Employee ID or mobile number.')
            </p>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="password">@lang('Password') <small class="text-muted">(@lang('at least 6 characters'))</small></label>
                    <input type="password" class="form-control {{ $bad('password') }}" name="password" id="password" minlength="6" maxlength="100" autocomplete="new-password">
                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="password_confirmation">@lang('Confirm Password')</label>
                    <input type="password" class="form-control" name="password_confirmation" id="password_confirmation" maxlength="100" autocomplete="new-password">
                    <div class="invalid-feedback">@lang('The two passwords are not the same.')</div>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <small class="text-muted">
                        @if ($employee)
                            {{ $employee->password ? __('A password is set. Type a new one only to change it.') : __('No password yet — this employee cannot sign in.') }}
                        @else
                            @lang('Leave empty if this employee should not use the portal yet.')
                        @endif
                    </small>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg"></i> {{ $employee ? __('Update') : __('Save') }}</button>
            <a href="{{ route('admin.employee.index') }}" class="btn btn-outline-secondary">@lang('Cancel')</a>
        </div>
    </div>
</form>

@push('script')
    <script>
        (function () {
            'use strict';
            var form = document.getElementById('employeeForm');
            var el = function (id) { return document.getElementById(id); };

            function rules() {
                var same = el('password').value === el('password_confirmation').value;
                el('password_confirmation').setCustomValidity(same ? '' : 'mismatch');
                el('salary_amount').required = el('salary_allow').value === 'Yes';
                var person = el('emergency_contact_name'), phone = el('emergency_contact');
                person.required = !!phone.value.trim();
                phone.required = !!person.value.trim();
            }

            // Designations of the chosen department (and those tied to none); cost centers of the chosen branch.
            function narrow(select, attr, wanted) {
                Array.prototype.forEach.call(select.options, function (o) {
                    var v = o.getAttribute(attr);
                    o.hidden = !!(o.value && v && wanted && v !== wanted);
                });
                if (select.selectedOptions[0] && select.selectedOptions[0].hidden) { select.value = ''; }
            }
            function places() {
                narrow(el('designation_id'), 'data-department', el('department_id').value);
                narrow(el('cost_center_id'), 'data-branch', el('branch_id').value);
                el('designation').required = !el('designation_id').value;
            }
            el('designation_id').addEventListener('change', function () {
                var o = this.selectedOptions[0];
                if (o && o.value && !el('designation').value.trim()) { el('designation').value = o.getAttribute('data-name'); }
            });
            form.addEventListener('change', places);
            places();

            form.addEventListener('input', rules);
            form.addEventListener('change', rules);
            form.addEventListener('submit', function (event) {
                rules();
                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.classList.add('was-validated');
                    var first = form.querySelector(':invalid');
                    first.scrollIntoView({ block: 'center' });
                    first.focus({ preventScroll: true });
                    return;
                }
                form.querySelector('[type=submit]').disabled = true;
            });
            window.addEventListener('pageshow', function () { form.querySelector('[type=submit]').disabled = false; });
            rules();
        })();
    </script>
@endpush
