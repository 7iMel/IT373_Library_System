@extends('layouts.app')
@section('title', 'Favorites - Library System')
@section('content')
    <h1 class="h2 mb-3">Favorites</h1>
    <div class="row g-3">
        @forelse($favorites as $favorite)
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100">
                    @include('partials.book-cover', ['book' => $favorite->book])
                    <div class="card-body d-flex flex-column">
                        <h2 class="h6">{{ $favorite->book->title }}</h2>
                        <p class="small text-secondary">{{ $favorite->book->author }}</p>
                        <div class="mt-auto d-flex gap-2">
                            <a class="btn btn-safe btn-sm" href="{{ route('books.show', $favorite->book) }}">Details</a>
                            <form method="POST" action="{{ route('favorites.toggle', $favorite->book) }}">@csrf<button class="btn btn-danger btn-sm" type="submit">Remove</button></form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-warning">No favorites yet.</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $favorites->links('pagination::bootstrap-5') }}</div>
@endsection
