@extends('layouts.app')
@section('title', 'Register - Library System')
@section('content')
    <div class="container d-flex justify-content-center px-3">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4">
                <h1 class="h3 text-center mb-3">Library System</h1>
                <h2 class="h5 text-center mb-3">Create an account</h2>
                <form method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label" for="name">Name</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email') }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <input class="form-control @error('password') is-invalid @enderror" id="password" type="password" name="password" required>
                            <button class="btn btn-safe" type="button" data-password-toggle="password">Show</button>
                        </div>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Confirm password</label>
                        <div class="input-group">
                            <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required>
                            <button class="btn btn-safe" type="button" data-password-toggle="password_confirmation">Show</button>
                        </div>
                    </div>
                    <button class="btn btn-positive w-100" type="submit">Create account</button>
                </form>
                <p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Already have an account? Login</a></p>
            </div>
        </div>
    </div>
@endsection
