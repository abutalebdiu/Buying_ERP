@extends('admin.layouts.app', ['title' => 'Asset Details'])
@section('panel')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">@lang('Asset Details')
                <a href="{{ route('admin.asset.create') }}" class="btn btn-primary btn-sm float-end"> <i
                        class="fa fa-plus"></i> @lang('Add New Asset')</a>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-striped">
                    <tbody>
                        <tr>
                            <th>@lang('Code')</th>
                            <td style="text-align: left"> {{ $asset->code ?: '-' }} </td>
                        </tr>
                        <tr>
                            <th>@lang('Name')</th>
                            <td style="text-align: left"> {{ $asset->title }} </td>
                        </tr>
                        <tr>
                            <th>@lang('Category')</th>
                            <td style="text-align: left"> {{ $place->category ?? '-' }} </td>
                        </tr>
                        <tr>
                            <th>@lang('Branch / Department')</th>
                            <td style="text-align: left"> {{ $place->branch ?? '-' }} / {{ $place && $place->cc_code ? trim($place->cc_code . ' ' . $place->cc_name) : '-' }} </td>
                        </tr>
                        <tr>
                            <th>@lang('Location')</th>
                            <td style="text-align: left"> {{ $asset->location ?: '-' }} </td>
                        </tr>
                        <tr>
                            <th>@lang('Quantity')</th>
                            <td style="text-align: left"> {{ number_format((int) $asset->qty) }} </td>
                        </tr>
                        <tr>
                            <th>@lang('Price')</th>
                            <td style="text-align: left"> {{ en2bn(number_format($asset->price, 2, '.', ',')) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Purchase Date')</th>
                            <td style="text-align: left"> {{ en2bn($asset->purchase_date) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Expired Date')</th>
                            <td style="text-align: left"> {{ en2bn($asset->expired_date) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Description')</th>
                            <td style="text-align: left"> {{ $asset->description }}</td>
                        </tr>
                        <tr>
                            <th>@lang('Status')</th>
                            <td style="text-align: left">
                                <span class="btn btn-{{ statusButton($asset->status) }} btn-sm">{{ $asset->status }}</span>
                            </td>
                        </tr>
                        <tr>
                            <th>@lang('Action')</th>
                            <td style="text-align: left">
                                <div class="btn-group">
                                    <button data-bs-toggle="dropdown">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a href="{{ route('admin.asset.edit', $asset->id) }}">
                                                <i class="bi bi-pencil"></i> @lang('Edit')
                                            </a>
                                        </li>

                                        <li>
                                            <button class="dropdown-item text-danger confirmationBtn"
                                                data-action="{{ route('admin.asset.destroy', $asset->id) }}"
                                                data-question="@lang('Are you sure to Delete this Asset?')" type="button">
                                                <i class="fa fa-trash"></i>@lang('Delete')
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                    </tbody>
                </table><!-- table end -->
            </div>
        </div>
    </div>

    @include('admin.hr.partials.asset-people', ['asset' => $asset])

    <x-destroy-confirmation-modal />
@endsection
