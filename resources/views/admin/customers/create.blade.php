@extends('admin.layouts.app', ['title' => 'Add New Customer'])
@section('panel')
    @include('admin.partials.party_form', ['party' => 'customer', 'user' => null])
@endsection
