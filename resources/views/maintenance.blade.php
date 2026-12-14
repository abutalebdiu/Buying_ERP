{{-- `layouts.master` does not exist and never did — there is no
     resources/views/layouts/ directory — so turning maintenance mode on served
     a 500 to every visitor instead of the notice. Same alias layout the cookie
     and policy pages use. --}}
@extends('web.layouts.frontend',['title'=>'Maintenance'])
@section('content')
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card custom--card">
                    <div class="card-header">
                        <h5 class="card-title"> @lang('Maintenance') </h5>
                    </div>
                    <div class="card-body">
                        {!! \App\Lib\CmsText::html(@$maintenance->data_values->description) !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
