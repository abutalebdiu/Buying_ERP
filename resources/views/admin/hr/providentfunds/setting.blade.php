@extends('admin.layouts.app', ['title' => 'Provident Fund Rules'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Provident Fund Rules"
                 :action="route('admin.providentfund.setting.update')"
                 :back="route('admin.providentfund.members')" backLabel="Members"
                 submit="Save Rules" size="col-xl-9">

        <div class="col-12">
            {{-- These are settings rather than constants because a fund's trust
                 deed may be more generous than the statutory minimum. The
                 defaults shipped are the minimum. --}}
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i>
                @lang('Under the Bangladesh Labour Act 2006 (s.264(9)) a worker qualifies after one year of service, contributes 7–8% of basic wages, and the employer contributes an equal amount. Change these only to match your fund\'s trust deed.')
            </div>
        </div>

        <x-form-field label="Employee Contribution (%)" name="pf_rate" width="col-12 col-md-4" required
                      hint="Deducted from the member's salary.">
            <input type="number" step="0.01" min="0" max="100" name="pf_rate" id="pf_rate" class="form-control"
                   value="{{ old('pf_rate', gs('pf_rate')) }}" required>
        </x-form-field>

        <x-form-field label="Employer Contribution (%)" name="pf_employer_rate" width="col-12 col-md-4" required
                      hint="A company cost — never deducted from pay.">
            <input type="number" step="0.01" min="0" max="100" name="pf_employer_rate" id="pf_employer_rate"
                   class="form-control" value="{{ old('pf_employer_rate', gs('pf_employer_rate')) }}" required>
        </x-form-field>

        <x-form-field label="Calculated On" name="pf_basis" width="col-12 col-md-4" required
                      hint="The Act reckons on basic wages.">
            <select name="pf_basis" id="pf_basis" class="form-select" required>
                <option value="basic" @selected(old('pf_basis', gs('pf_basis')) === 'basic')>
                    @lang('Basic Salary')
                </option>
                <option value="gross" @selected(old('pf_basis', gs('pf_basis')) === 'gross')>
                    @lang('Gross Salary')
                </option>
            </select>
        </x-form-field>

        <x-form-field label="Qualifying Period (months)" name="pf_eligibility_months" width="col-12 col-md-6" required
                      hint="Service completed before contributions begin. The statutory figure is 12.">
            <input type="number" min="0" max="120" name="pf_eligibility_months" id="pf_eligibility_months"
                   class="form-control" value="{{ old('pf_eligibility_months', gs('pf_eligibility_months')) }}" required>
        </x-form-field>

        <x-form-field label="Default Profit Rate (%)" name="pf_profit_rate" width="col-12 col-md-6" required
                      hint="Suggested when crediting the year's profit; it can be changed at that point.">
            <input type="number" step="0.01" min="0" max="100" name="pf_profit_rate" id="pf_profit_rate"
                   class="form-control" value="{{ old('pf_profit_rate', gs('pf_profit_rate')) }}" required>
        </x-form-field>

        <div class="col-12">
            <div class="alert alert-warning mb-0">
                <i class="bi bi-exclamation-triangle"></i>
                @lang('Changing a rate affects salary generated from now on. Months already generated keep the figures they were generated with — re-generate a month if you want it recalculated.')
            </div>
        </div>

    </x-form-card>
    </div>
@endsection
