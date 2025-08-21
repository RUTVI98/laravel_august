@extends('layouts.master')

@section('title', ' Register Page')

@section('content')

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="mt-4 card card-body shadow">

                    <h4>Register Page</h4>

                    <form id="registerForm">
                        @csrf
                        <div class="mb-3">
                            Name:
                            <input type="text" name="name" class="form-control" required />
                        </div>
                        <div class="mb-3">
                            Email Id:
                            <input type="email" name="email" class="form-control" required />
                        </div>
                        <div class="mb-3">
                            Password:
                            <input type="password" name="password" class="form-control" required />
                        </div>
                        <div class="mb-3">
                            <button type="submit" class="btn btn-primary w-100">Register Now</button>
                        </div>
                        <div class="text-center">
                            <a href="{{ route('login') }}">Click here to Login</a>
                        </div>
                    </form>

                </div>
            </div>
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
    </style>
@endpush

@push('scripts')

    <script>
        $(document).ready(function () {
            $("#registerForm").validate({
                errorPlacement: function (error, element) {
                    error.insertAfter(element);
                },
                rules: {
                    name: { minlength: 2 },
                    password: { minlength: 8 }
                },
                messages: {
                    name: { minlength: "Your Name must be at least 2 characters long." },
                    password: { minlength: "Your Password must be at least 8 characters long." }
                }
            });

            $("#registerForm").on("submit", function (e) {
                e.preventDefault();
                $(".alert").remove();

                if (!$(this).valid()) return;

                $.ajax({
                    url: "{{ route('register_error') }}",
                    method: "POST",
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function (response) {
                        window.location.href = "{{ route('login') }}";
                    },
                    error: function (xhr) {
                        let message = "An error occurred.";
                        if (xhr.status === 400 || xhr.status === 422) {
                            const errors = xhr.responseJSON?.error || xhr.responseJSON?.errors;

                            if (typeof errors === 'object') {
                                message = Object.values(errors)
                                    .flat()
                                    .join("<br>");
                            } else {
                                message = errors || "Invalid input.";
                            }
                        }
                        else if (xhr.status === 500) {
                            message = "Internal server error. Please try again later.";
                        } else {
                            message = xhr.responseJSON?.error || "Unexpected error.";
                        }
                        $(".content main").prepend('<div class="alert alert-danger">' + message + '</div>');

                    }
                });
            });
        });
    </script>
@endpush