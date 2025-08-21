@extends('layouts.master')

@section('title', ' Dashboard Page')

@section('content')

    <div class="container">
        <div class="mt-4 card card-body shadow">
            @if(Auth::guard('admin')->check())
               <h2>ID : {{ Auth::guard('admin')->id() }} , USER : {{ Auth::guard('admin')->user()->name }} </h2>
            @endif
            <h4>Welcome to Dashboard</h4>
            <h6>Thank You For Visiting !</h6>

            <div>
                <a href="{{ route('logout') }}" class="btn btn-danger">Logout</a>
                <a href="{{ route('category_index') }}" class="btn btn-primary">CRUD FOR Category</a>
                <a href="{{ route('product') }}" class="btn btn-primary">CRUD FOR Product</a>
            </div>
        </div>
    </div>
@endsection