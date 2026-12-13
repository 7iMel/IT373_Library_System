@extends('layouts.app')
@section('title', 'Recommendations - Library System')
@section('content')
    <h1 class="h2 mb-3">Recommendations</h1>
    <div class="row g-3">
        @forelse($recommendations as $book)
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100">@include('partials.book-cover', ['book' => $book])<div class="card-body d-flex flex-column"><h2 class="h6">{{ $book->title }}</h2><p class="small text-secondary">{{ $book->author }}</p><a class="btn btn-safe btn-sm mt-auto" href="{{ route('books.show', $book) }}">Details</a></div></div>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-warning">No recommendations available yet.</div></div>
        @endforelse
    </div>
@endsection
