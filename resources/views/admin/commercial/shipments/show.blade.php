@extends('admin.layouts.app', ['title' => 'Shipment Details'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-card-text"></i></span>
                    <div>
                        <h5 class="erp-title">@lang('Shipment Details')</h5>
                        <div class="erp-sub">#{{ $shipment->id }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.shipment.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Shipments')</a>
                    @if (adminCan('admin.shipment.edit') && ! $shipment->record_locked)
                        <a href="{{ route('admin.shipment.edit', $shipment->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> @lang('Edit')</a>
                    @endif
                    @if (adminCan('admin.shipment.destroy') && ! $shipment->record_locked)
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm"
                           onclick="return confirmDelete('{{ route('admin.shipment.destroy', $shipment->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <dl class="row erp-detail mb-0">
                    <div class="col-12 col-md-4">
                        <dt>@lang('Buyer')</dt>
                        <dd>{{ collect([optional($shipment->buyer)->code, optional($shipment->buyer)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Factory')</dt>
                        <dd>{{ collect([optional($shipment->factory)->code, optional($shipment->factory)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Model')</dt>
                        <dd>{{ __(\App\Support\OrderMerch::MODELS[$shipment->business_model ?? ''] ?? (string) $shipment->business_model) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ship Mode')</dt>
                        <dd>{{ __(\App\Support\OrderMerch::SHIP_MODES[$shipment->ship_mode ?? ''] ?? (string) $shipment->ship_mode) }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Incoterm')</dt>
                        <dd>{{ collect([optional($shipment->incoterm)->code, optional($shipment->incoterm)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Port of Loading')</dt>
                        <dd>{{ collect([optional($shipment->loadingPort)->code, optional($shipment->loadingPort)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Port of Discharge')</dt>
                        <dd>{{ collect([optional($shipment->dischargePort)->code, optional($shipment->dischargePort)->name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Final Destination')</dt>
                        <dd>{{ $shipment->destination }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Forwarder')</dt>
                        <dd>{{ collect([optional($shipment->forwarder)->code, optional($shipment->forwarder)->company_name])->filter()->implode(' - ') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Vessel / Flight')</dt>
                        <dd>{{ $shipment->vessel }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Voyage')</dt>
                        <dd>{{ $shipment->voyage }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('Ex-Factory')</dt>
                        <dd>{{ optional($shipment->ex_factory_on)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('ETD')</dt>
                        <dd>{{ optional($shipment->etd)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('ETA')</dt>
                        <dd>{{ optional($shipment->eta)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('B/L or AWB No.')</dt>
                        <dd>{{ $shipment->bl_no }}</dd>
                    </div>
                    <div class="col-12 col-md-4">
                        <dt>@lang('B/L or AWB Date')</dt>
                        <dd>{{ optional($shipment->bl_date)->format('d M Y') }}</dd>
                    </div>
                    <div class="col-12">
                        <dt>@lang('Remarks')</dt>
                        <dd>{!! nl2br(e($shipment->remarks)) !!}</dd>
                    </div>
                    @isset($shipment->status)
                        <div class="col-12 col-md-4">
                            <dt>@lang('Status')</dt>
                            <dd><span class="badge bg-{{ statusButton($shipment->status) }}">{{ $shipment->status }}</span></dd>
                        </div>
                    @endisset
                </dl>
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Added') {{ optional($shipment->created_at)->format('d M Y h:i A') }}
                    @if (method_exists($shipment, 'entryuser')) @lang('by') {{ optional($shipment->entryuser)->name ?? '-' }} @endif</span>
                <span><i class="bi bi-pencil-square"></i> @lang('Last updated') {{ optional($shipment->updated_at)->format('d M Y h:i A') }}
                    @if (method_exists($shipment, 'edituser') && $shipment->edit_id) @lang('by') {{ optional($shipment->edituser)->name }} @endif</span>
            </div>
        </div>

        @include('admin.commercial.partials.shipment-next-step', ['item' => $shipment])
        @include('admin.commercial.partials.shipment-summary', ['item' => $shipment])
        @include('admin.logistics.partials.shipment-tracking', ['item' => $shipment])
        @include('admin.partials.erp-related', [
            'title' => 'Shipment Lines',
            'route' => 'shipmentline',
            'rows' => $related['shipment_lines'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('shipment_lines') : $shipment->children_locked),
            'columns' => [
                'Order Line' => fn ($r) => \App\Support\Sourcing::lineLabel($r->order_detail_id),
                'Delivery' => fn ($r) => \App\Support\Qc::deliveryLabel($r->order_delivery_id),
                'Qty (pcs)' => fn ($r) => \App\Lib\ErpFormat::number($r->qty, 3, 2),
                'Cartons' => fn ($r) => $r->cartons,
                'FOB Value' => fn ($r) => \App\Lib\ErpFormat::number($r->fob_value, 4, 2),
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Commercial Invoices',
            'route' => 'commercialinvoice',
            'rows' => $related['commercial_invoices'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('commercial_invoices') : $shipment->children_locked),
            'columns' => [
                'Invoice No.' => fn ($r) => $r->code,
                'Buyer' => fn ($r) => collect([optional($r->buyer)->code, optional($r->buyer)->company_name])->filter()->implode(' - '),
                'Invoice Date' => fn ($r) => optional($r->ci_date)->format('d M Y'),
                'Currency' => fn ($r) => $r->currency?->code,
                'Invoice Total' => fn ($r) => \App\Lib\ErpFormat::number($r->total, 4, 2),
                'Stage' => fn ($r) => $r->stage_label,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Packing Lists',
            'route' => 'packinglist',
            'rows' => $related['packing_lists'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('packing_lists') : $shipment->children_locked),
            'columns' => [
                'Packing List No.' => fn ($r) => $r->code,
                'Commercial Invoice' => fn ($r) => $r->commercialInvoice?->code,
                'Cartons' => fn ($r) => $r->total_cartons,
                'Net Weight (kg)' => fn ($r) => \App\Lib\ErpFormat::number($r->net_kg, 3, 2),
                'Gross Weight (kg)' => fn ($r) => \App\Lib\ErpFormat::number($r->gross_kg, 3, 2),
                'Volume (CBM)' => fn ($r) => \App\Lib\ErpFormat::number($r->cbm, 3, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Document Checklist',
            'route' => 'docchecklist',
            'rows' => $related['doc_checklists'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('doc_checklists') : $shipment->children_locked),
            'columns' => [
                'Document' => fn ($r) => __(\App\Support\Export::DOC_TYPES[$r->doc_type ?? ''] ?? (string) $r->doc_type),
                'Required by Bank' => fn ($r) => $r->required ? __('Yes') : __('No'),
                'Ready On' => fn ($r) => optional($r->ready_on)->format('d M Y'),
                'Remarks' => fn ($r) => $r->remarks,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Certificates of Origin',
            'route' => 'coorecord',
            'rows' => $related['coo_records'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('coo_records') : $shipment->children_locked),
            'columns' => [
                'Certificate' => fn ($r) => __(\App\Support\Export::COO_TYPES[$r->type ?? ''] ?? (string) $r->type),
                'Certificate No.' => fn ($r) => $r->number,
                'Issued On' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'Issued By' => fn ($r) => $r->issued_by,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Shipping Instructions',
            'route' => 'shippinginstruction',
            'rows' => $related['shipping_instructions'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('shipping_instructions') : $shipment->children_locked),
            'columns' => [
                'Sent On' => fn ($r) => optional($r->sent_on)->format('d M Y'),
                'Consignee' => fn ($r) => \Illuminate\Support\Str::limit($r->consignee, 80),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'EXP Forms',
            'route' => 'expform',
            'rows' => $related['exp_forms'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('exp_forms') : $shipment->children_locked),
            'columns' => [
                'EXP No.' => fn ($r) => $r->exp_no,
                'Commercial Invoice' => fn ($r) => $r->commercialInvoice?->code,
                'Issued On' => fn ($r) => optional($r->issued_on)->format('d M Y'),
                'EXP Value' => fn ($r) => \App\Lib\ErpFormat::number($r->value, 4, 2),
                'Currency' => fn ($r) => $r->currency?->code,
                'Submit to Bank By' => fn ($r) => optional($r->submit_due_on)->format('d M Y'),
                'Submitted to Bank On' => fn ($r) => ($r->submitted_on ? \Carbon\Carbon::parse($r->submitted_on)->format('d M Y') : $r->exp_state[1]),
                'Money Due By' => fn ($r) => optional($r->repatriation_due_on)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Bills of Export',
            'route' => 'exportdeclaration',
            'rows' => $related['export_declarations'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('export_declarations') : $shipment->children_locked),
            'columns' => [
                'Bill of Export No.' => fn ($r) => $r->number,
                'Declared On' => fn ($r) => optional($r->declared_on)->format('d M Y'),
                'Customs Station' => fn ($r) => __(\App\Support\Export::CUSTOMS_STATIONS[$r->customs_station ?? ''] ?? (string) $r->customs_station),
                'C&F Agent' => fn ($r) => collect([optional($r->cnfAgent)->code, optional($r->cnfAgent)->company_name])->filter()->implode(' - '),
                'Assessed Value' => fn ($r) => \App\Lib\ErpFormat::number($r->assessed_value, 4, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Bookings',
            'route' => 'booking',
            'rows' => $related['bookings'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('bookings') : $shipment->children_locked),
            'columns' => [
                'Booking Ref.' => fn ($r) => $r->code,
                'Forwarder' => fn ($r) => collect([optional($r->forwarder)->code, optional($r->forwarder)->company_name])->filter()->implode(' - '),
                'Booking No.' => fn ($r) => $r->booking_no,
                'Booked On' => fn ($r) => optional($r->booked_on)->format('d M Y'),
                'Cargo Cut-off' => fn ($r) => optional($r->cut_off)->format('d M Y h:i A'),
                'Container Type' => fn ($r) => __(\App\Support\Logistics::containerTypes()[$r->container_type ?? ''] ?? (string) $r->container_type),
                'Containers' => fn ($r) => $r->container_qty,
                'ETD' => fn ($r) => optional($r->etd)->format('d M Y'),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Containers',
            'route' => 'container',
            'rows' => $related['containers'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('containers') : $shipment->children_locked),
            'columns' => [
                'Container No.' => fn ($r) => $r->container_no,
                'Seal No.' => fn ($r) => $r->seal_no,
                'Size' => fn ($r) => __(\App\Support\Logistics::sizeOptions()[$r->size ?? ''] ?? (string) $r->size),
                'Loaded Volume (CBM)' => fn ($r) => \App\Lib\ErpFormat::number($r->cbm, 3, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Tracking Events',
            'route' => 'shipmentevent',
            'rows' => $related['shipment_events'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('shipment_events') : $shipment->children_locked),
            'columns' => [
                'Event' => fn ($r) => $r->event_label,
                'Date & Time' => fn ($r) => optional($r->happened_at)->format('d M Y h:i A'),
                'Place' => fn ($r) => $r->location,
                'Note' => fn ($r) => $r->note,
                'Status' => fn ($r) => $r->status,
            ],
        ])
        @include('admin.partials.erp-related', [
            'title' => 'Freight Bills',
            'route' => 'freightbill',
            'rows' => $related['freight_bills'] ?? collect(),
            'addQuery' => ['shipment_id' => $shipment->id],
            'locked' => (bool) (method_exists($shipment, 'childLocked') ? $shipment->childLocked('freight_bills') : $shipment->children_locked),
            'columns' => [
                'Bill No.' => fn ($r) => $r->bill_no,
                'Billed By' => fn ($r) => collect([optional($r->vendor)->code, optional($r->vendor)->company_name])->filter()->implode(' - '),
                'Charge' => fn ($r) => $r->costHead?->name,
                'Bill Date' => fn ($r) => optional($r->bill_on)->format('d M Y'),
                'Currency' => fn ($r) => $r->currency?->code,
                'Bill Amount' => fn ($r) => \App\Lib\ErpFormat::number($r->amount, 4, 2),
                'Paid' => fn ($r) => \App\Lib\ErpFormat::number($r->paid_amount, 4, 2),
                'In BDT' => fn ($r) => \App\Lib\ErpFormat::number($r->base_amount, 2, 2),
                'Status' => fn ($r) => $r->status,
            ],
        ])
    </div>
    @include('admin.partials.attachments', ['type' => 'shipment', 'record' => $shipment])
@endsection
