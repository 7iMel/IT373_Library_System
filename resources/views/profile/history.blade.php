@extends('layouts.app')
@section('title', 'Reading History - Library System')
@section('content')
    <h1 class="h2 mb-3">Reading History</h1>
    <div class="row g-3">
        @forelse($history as $item)
            <div class="col-sm-6 col-lg-3">
                <div class="card h-100">@include('partials.book-cover', ['book' => $item->book])<div class="card-body"><h2 class="h6">{{ $item->book->title }}</h2><p class="small text-secondary">{{ $item->book->author }}</p><p class="small">Read {{ $item->read_at->format('M j, Y') }}</p><a class="btn btn-safe btn-sm" href="{{ route('books.show', $item->book) }}">Details</a></div></div>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-warning">No reading history yet.</div></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $history->links('pagination::bootstrap-5') }}</div>
@endsection
