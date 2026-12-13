@extends('layouts.app')
@section('title', 'My Profile - Library System')
@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    @if($user->avatar)
                        <img class="rounded-circle object-fit-cover mb-3" src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}" width="120" height="120">
                    @else
                        @php($initials = collect(explode(' ', $user->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->join(''))
                        <div class="rounded-circle bg-danger text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:120px;height:120px;font-size:2rem">{{ $initials }}</div>
                    @endif
                    <h1 class="h4">{{ $user->name }}</h1>
                    <p class="text-secondary mb-1">{{ $user->email }}</p>
                    <span class="badge {{ $user->isAdmin() ? 'bg-dark' : 'badge-success' }}">{{ ucfirst($user->role) }}</span>
                    <p class="small text-secondary mt-3 mb-0">Member since {{ $user->created_at->format('F j, Y') }}</p>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header"><strong>Edit Profile</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf @method('PATCH')
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name">Name</label>
                                <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="avatar">Profile photo</label>
                                <input class="form-control" id="avatar" type="file" name="avatar" accept="image/*">
                            </div>
                        </div>
                        <button class="btn btn-primary-action mt-3" type="submit">Save Changes</button>
                    </form>
                </div>
            </div>
            <div class="card shadow-sm">
                <div class="card-header"><strong>Change Password</strong></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf @method('PATCH')
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" type="password" name="current_password" required></div>
                            <div class="col-md-4"><label class="form-label" for="password">New password</label><input class="form-control" id="password" type="password" name="password" required></div>
                            <div class="col-md-4"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required></div>
                        </div>
                        <button class="btn btn-primary-action mt-3" type="submit">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <h2 class="h4 mt-4">Recommendations</h2>
    <div class="row g-3">
        @foreach($recommendations as $book)
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100">@include('partials.book-cover', ['book' => $book])<div class="card-body"><h3 class="h6">{{ $book->title }}</h3><p class="small text-secondary">{{ $book->author }}</p><a class="btn btn-safe btn-sm" href="{{ route('books.show', $book) }}">Details</a></div></div>
            </div>
        @endforeach
    </div>
@endsection
