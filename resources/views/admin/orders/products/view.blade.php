@extends('admin.layouts.app', ['title' => 'Products'])
@section('panel')
    <div class="card">
        <div class="card-header py-3">
            <h6 class="mb-0">Products </h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-lg-4 d-flex">
                    <div class="card border shadow-none w-100">
                        <div class="card-body">
                            <form class="row g-3" action="{{ route('admin.product.store') }}" method="POST"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="col-12">
                                    <label class="form-label" for="name">Name</label>
                                    <input id="name" class="form-control" type="text" name="name" placeholder="Product name"
                                        required value="{{ old('name') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="category_id">Category</label>
                                    <select id="category_id" class="form-select" name="category_id">
                                        <option value="">Select</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach

                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Images</label>
                                    <div>
                                        <x-image-uploader name="image" class="w-100" type="product_image"
                                            :showSizeFileType=true />
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="description">Description</label>
                                    <textarea id="description" class="form-control" name="description" rows="3" cols="3" placeholder="Product Description"></textarea>
                                </div>
                                <div class="col-12">
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">Add Product</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-8 d-flex">
                    <div class="card border shadow-none w-100">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table align-middle table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>@lang('Action')</th>
                                            <th>@lang('SL')</th>
                                            <th>@lang('Name')</th>
                                            <th>@lang('Image')</th>
                                            <th>@lang('Category')</th>
                                            <th>@lang('Status')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($products as $item)
                                            <tr>
                                                <td>
                                                    <div class="btn-group">
                                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li>
                                                                <a href="{{ route('admin.product.edit', $item->id) }}"
                                                                    class="dropdown-item"><i class="bi bi-pencil-fill"></i> @lang('Edit info')</a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                                <td> {{ $loop->iteration }} </td>
                                                <td> {{ $item->name }} </td>
                                                <td>
                                                    <div
                                                        class="gap-2 d-md-flex align-items-center justify-content-end justify-content-lg-start">
                                                        <div class="avatar avatar--sm">
                                                            <img src="{{ getImage(getFilePath('product_image') . '/' . $item->image, getFileSize('product_image')) }}"
                                                                alt="@lang('Image')">
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>{{ optional($item->category)->name }}</td>
                                                <td> <span
                                                        class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>
            </div><!--end row-->
        </div>
    </div>
@endsection
