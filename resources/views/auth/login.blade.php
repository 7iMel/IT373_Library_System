@extends('layouts.app')
@section('content')
    <h1>Sign in</h1>
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
        </label>
        @error('email')
            <small>{{ $message }}</small>
        @enderror
        <label>Password
            <input type="password" name="password">
        </label>
        <button type="submit">Sign in</button>
    </form>
@endsection
