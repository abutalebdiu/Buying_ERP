@extends('admin.layouts.app',['title'=> 'Notifications'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="pb-5 notify__area">
    	@forelse($notifications as $notification)
        <a class="notify__item @if($notification->is_read == Status::NO) unread--notification @endif" href="{{ route('admin.notification.read',$notification->id) }}">
            <div class="notify__content">
                <h6 class="title">{{ __($notification->title) }}</h6>
                <span class="date"><i class="las la-clock"></i> {{ $notification->created_at->diffForHumans() }}</span>
            </div>
        </a>
        @empty
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">@lang('Notifications')</h5></div></div>
            </div>
            <div class="card-body">
                <h3 class="text-center">{{ __($emptyMessage) }}</h3>
            </div>
        </div>
        @endforelse
        <div class="mt-4 card-footer pagination-card-footer" style="border-top: none;">
            {{ paginateLinks($notifications) }}
        </div>
    </div>
    </div>
@endsection
@push('breadcrumb-plugins')
    <form method="POST" action="{{ route('admin.notifications.readAll') }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary">@lang('Mark All as Read')</button>
    </form>
@endpush
