@extends('admin.layouts.app',['title'=> 'Notifications'])
@section('panel')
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
            <div class="card-body">
                <h3 class="text-center">{{ __($emptyMessage) }}</h3>
            </div>
        </div>
        @endforelse
        <div class="mt-4 card-footer pagination-card-footer" style="border-top: none;">
            {{ paginateLinks($notifications) }}
        </div>
    </div>
@endsection
@push('breadcrumb-plugins')
    <form method="POST" action="{{ route('admin.notifications.readAll') }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary">@lang('Mark All as Read')</button>
    </form>
@endpush
