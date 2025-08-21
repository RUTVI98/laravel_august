@extends('layouts.master')
@section('title', ' Category Page')

    @section('content')
        <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Category List</h2>
                    <button class="btn btn-success btn-sm" id="addCategoryBtn">Add Category</button>
            </div>
            <div class="card-body">
                <table id="categoryTable" class="table table-bordered table-striped">
                    <thead class="table-dark">
                    </thead>
                </table>
            </div>
        </div>
    </div>
    <div class="modal fade" id="categoryModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="categoryForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Category Info</h5>
                    </div>
                    <div class="modal-body">
                        <label for="name">Category Name</label>
                        <input type="hidden" name="id" id="category_id" value="{{ $category->id }}">
                        <input type="text" name="name" id="name" class="form-control" required>
                        <div id="nameError" class="text-danger small mt-1"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
        @endsection

        @push('styles')
    <style>
        label.error {
            color: red;
            font-weight: bold;
            display: block;
            margin-top: 5px;
        }

        .dataTables_filter {
            margin-bottom: 20px;
        }
    </style>
@endpush

@push('scripts')
    <script>
        $(document).ready(function () {
            var table = $('#categoryTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('category_data') }}",
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                },
                columns: [
                    { title: 'ID', data: 'id' },
                    { title: 'Category Name', data: 'name' },
                    { title: 'Actions', data: 'actions', orderable: false, searchable: false }
                ]
            });

            $('#addCategoryBtn').click(function () {
                $('#categoryForm')[0].reset();
                $('#category_id').val('');
                $('#nameError').text('');
                $('#categoryModal').modal('show');
            });

            $(document).on('click', '.editBtn', function () {
                const id = $(this).data('id');
                $('#nameError').text('');
                $.get(`/category/${id}`, function (data) {
                    $('#category_id').val(data.id);
                    $('#name').val(data.name);
                    $('#categoryModal').modal('show');
                }).fail(function () {
                    alert("Failed to fetch category details.");
                });
            });

            $('#categoryForm').submit(function (e) {
                e.preventDefault();
                const id = $('#category_id').val();
                const url = id ? `{{ route('category_update') }}`: `{{ route('category_store') }}`;

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },

                    success: function () {
                        $('#categoryModal').modal('hide');
                        table.ajax.reload();
                    },
                    error: function (xhr) {
                        if (xhr.status === 422) {
                            $('#nameError').text("Please enter a valid name.");
                        } else if (xhr.status === 400) {
                            $('#nameError').text("Category name already exists.");
                        } else {
                            $('#nameError').text("Something went wrong.");
                        }
                    }

                });
            });

            $(document).on('click', '.deleteBtn', function () {
                if (confirm('Are you sure?')) {
                    var id = $(this).data('id');
                    $.ajax({
                        url: "{{ route('category_delete') }}",
                        method: 'POST',
                        data: {
                            id: id,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function () {
                            table.ajax.reload();
                        },
                        error: function (xhr) {
                            console.error(xhr.responseJSON);
                            alert('Delete failed: ' + (xhr.responseJSON?.error || 'Unknown error'));
                        }
                    });
                }
            });

        });
    </script>
    @endpush