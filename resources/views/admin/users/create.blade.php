@extends('admin.layouts.app', ['title' => 'Add New Supplier'])
@section('panel')
    @include('admin.partials.party_form', ['party' => 'supplier', 'user' => null])
@endsection
