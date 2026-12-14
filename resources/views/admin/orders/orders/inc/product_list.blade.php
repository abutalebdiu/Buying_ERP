<div class="row">
    @foreach ($products as $product)
        <div class="col-12 col-md-4 mb-3">
            <span class="btn btn-outline-dark w-100 product_id" data-id="{{ $product->id }}">
                {{ $product->name }}
            </span>
        </div>
    @endforeach
</div>

<div class="d-flex justify-content-center">
    {{ $products->appends(request()->input())->links() }}
</div>


