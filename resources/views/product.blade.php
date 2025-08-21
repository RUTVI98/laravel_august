@extends('layouts.master')

@section('title', ' Product Page')

@section('content')
    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Product Data</h4>
                <button id="addProductBtn" class="btn btn-success btn-sm">Add Product</button>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <select id="sortPrice" class="form-control">
                            <option value="">-- Sort by Price --</option>
                            <option value="asc">Low to High</option>
                            <option value="desc">High to Low</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select id="filterCategory" class="form-control">
                            <option value="">-- All Categories --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <input type="number" id="filterMinPrice" class="form-control" placeholder="Min Price">
                        <input type="number" id="filterMaxPrice" class="form-control" placeholder="Max Price">
                    </div>
                </div>

                <table id="productTable" class="table table-bordered table-striped table-hover">
                    <thead class="table-dark">
                    </thead>
                </table>

            </div>
        </div>
    </div>

    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="productForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Product Info</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="productId">
                        <select name="category_id" id="category_id" class="form-select mb-2" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="name" id="name" class="form-control mb-2" placeholder="Product Name">
                        <input type="text" name="price" id="price" class="form-control mb-2" placeholder="Price">
                        <input type="text" name="quantity" id="quantity" class="form-control mb-2" placeholder="Quantity">
                        <input type="text" name="colour" id="colour" class="form-control mb-2" placeholder="Color">
                        <div id="nameError" class="text-danger fw-bold small mt-1"></div>

                        <input type="file" name="images[]" id="images" class="form-control mb-2" multiple>
                        <div id="imageError" class="text-danger fw-bold small"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Save Product</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="imageModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Product Images</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="imageModalBody" style="display:flex; flex-wrap:wrap; gap:10px;"></div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .image-wrapper {
            width: 150px;
            height: 150px;
            position: relative;
        }

        .image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 6px;
        }

        label.error {
            color: red;
            font-weight: bold;
            display: block;
            margin-top: 5px;
        }

        .dataTables_filter {
            margin-bottom: 15px;
        }
    </style>
@endpush

@push('scripts')

    <script>
        var table;
        $(document).ready(function () {
            table = $('#productTable').DataTable({
                serverSide: true,
                processing: true,

                ajax: {
                    url: "{{ route('product_datatable') }}",
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    data: function (d) {
                        d.search_category = $('#categoryFilter').val(); 
                        d.category_id = $('#filterCategory').val() || 0;
                        d.price_from = $('#filterMinPrice').val() || '';
                        d.price_to = $('#filterMaxPrice').val() || '';
                        d.price_sort = $('#sortPrice').val() || 'asc';
                    }
                },

                columns: [
                    { title: "ID", data: 'id', name: 'id' },    
                    { title: "Category", data: 'category_name', name: 'categories.name' },
                    { title: "Name", data: 'name', name: 'name' },
                    { title: "Price", data: 'price', name: 'price' },
                    { title: "Quantity", data: 'quantity', name: 'quantity' },
                    { title: "Color", data: 'colour', name: 'colour' },
                    {
                        title: "Image",
                        data: 'image',
                        render: function (data, type, row) {
                            return `<button class="btn btn-sm btn-outline-info viewImagesBtn" data-id="${row.id}">View</button>`;
                        }
                    },

                    { title: "Action", data: 'actions', orderable: false }
                ],
                columnDefs: [
                    {
                        targets: [4, 6, 7],
                        orderable: false,
                    }
                ]
            });
            $('#categoryFilter,#sortPrice,#filterCategory, #filterMinPrice, #filterMaxPrice').on('change', function () {
                table.ajax.reload();
            });

            $('#addProductBtn').click(function () {
                $('#productModal').modal('show');
                $('#productForm')[0].reset();
                $('#productId').val('');
                $('#nameError').text('');
                $('#imageError').text('');
            });

            $(document).on('click', '.viewImagesBtn', function () {
                const productId = $(this).data('id');
                $.ajax({
                    url: '{{ route('product_images') }}',
                    method: 'POST',
                    data: {
                        id: productId,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        const images = response.data.images;
                        const assetBase = "{{ asset('storage/products') }}";

                        const container = $('#imageModalBody');
                        container.empty();
                        if (!images || !Array.isArray(images) || images.length === 0) {
                            container.append('<p>No images found.</p>');
                            return;
                        }

                        // Append new images
                        images.forEach(img => {
                            container.append(`
                        <div class="image-wrapper position-relative d-inline-block m-2">
                            <img src="${assetBase}/${img.image_path}" 
                                 class="img-thumbnail" 
                                 style="max-width: 150px; max-height: 150px;" />
                            <button type="button" 
                                    class="delete-image btn btn-danger btn-sm position-absolute top-0 end-0 m-1" 
                                    data-id="${img.id}" 
                                    title="Delete">
                                <i class="bi bi-trash-fill fs-6"></i>
                            </button>
                        </div>
                    `);
                        });

                        $('#imageModal').modal('show');
                    },
                    error: function () {
                        alert('Failed to fetch images.');
                    }
                });
            });

            $('#imageModalBody').on('click', '.delete-image', function () {
                const button = $(this);
                const imageId = button.data('id');
                $.ajax({
                    url: "{{ route('product_image_delete') }}",
                    type: 'DELETE',
                    data: { id: imageId },
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function (res) {
                        if (res.status === true) {
                            button.closest('.image-wrapper').remove();
                        } else {
                            alert(res.message || 'Failed to delete image.');
                        }
                    },
                    error: function (xhr) {
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            alert(xhr.responseJSON.message);
                        } else {
                            alert('Something went wrong!');
                        }
                    }
                });
            });

            $(document).on('click', '.editBtn', function () {
                $('#productId').val($(this).data('id'));
                $('#category_id').val($(this).data('category-id'));
                $('#name').val($(this).data('name'));
                $('#price').val($(this).data('price'));
                $('#quantity').val($(this).data('quantity'));
                $('#colour').val($(this).data('colour'));
                $('#action').val('update');
                $('#productModal').modal('show');
            });

        });

        $(document).on('click', '.deleteBtn', function () {
            const id = $(this).data('id');
            if (confirm("Delete this product?")) {
                $.ajax({
                    url: `{{ route('product_delete') }}`,
                    type: 'DELETE',
                    data: { id: id },
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: res => {
                        if (res.status === 'success') {
                            table.ajax.reload();

                        } else {
                            alert(res.message || 'Unexpected response');
                        }
                    }
                });
            }
        });

        $.validator.addMethod("filetype", function (value, element, param) {
            const types = param.map(t => t.toLowerCase());
            if (element.files.length === 0) return true;
            for (let i = 0; i < element.files.length; i++) {
                const ext = element.files[i].name.split('.').pop().toLowerCase();
                if (!types.includes(ext)) return false;
            }
            return true;
        }, "Invalid file type.");

        $.validator.addMethod("filesize", function (value, element, param) {
            for (let i = 0; i < element.files.length; i++) {
                if (element.files[i].size > param) return false;
            }
            return true;
        }, "File too large.");

        $.validator.addMethod("minfiles", function (value, element, param) {
            return element.files.length >= param;
        }, "Upload at least {0} files.");

        $.validator.addMethod("maxfiles", function (value, element, param) {
            return element.files.length <= param;
        }, "Maximum {0} files allowed.");

        $("#productForm").validate({
            rules: {
                category_id: { required: true },
                name: { required: true },
                price: { required: true, number: true },
                quantity: { required: true, digits: true },
                colour: { required: true },
                images: {
                    required: true,
                    filetype: ["jpg", "jpeg", "png"],
                    filesize: 2 * 1024 * 1024,
                    minfiles: 2,
                    maxfiles: 10
                }
            },
            messages: {
                category_id: {
                    required: "Select one category"
                },
                name: {
                    required: "Please enter a Product name"
                },
                price: {
                    required: "Please enter price",
                    number: "Enter Number only "
                },
                quantity: {
                    required: "Quantity Required",
                    digits: "Digits only"
                },
                colour: {
                    required: "Enter color"
                }
            },
            errorPlacement: function (error, element) {
                if (element.attr("name") === "images") {
                    $("#imageError").html(error);
                } else {
                    error.insertBefore(element);
                }
            },
            submitHandler: function (form) {

                const id = $('#productId').val();
                const existingCount = id ? $('#imageModalBody .image-wrapper').length : 0;
                const newCount = $('#images')[0].files.length;
                const totalCount = existingCount + newCount;

                if (!id && newCount < 2) {
                    $('#imageError').text("Upload at least 2 Images.");
                    return;
                }
                if (totalCount > 10) {
                    $('#imageError').text("Maximum 10 images allowed.");
                    return;
                }

                const formData = new FormData(form);
                const url = id ? `{{ route('product_update') }}` : `{{ route('product_store') }}`;
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function (res) {

                        $('#productModal').modal('hide');
                        table.ajax.reload();

                    },
                    error: function (xhr) {
                        const err = xhr.responseJSON?.message || 'Something went wrong.';
                        $('#imageError').text(err);
                    }
                });
            }
        });
    </script>
@endpush
