@extends('layouts.app')
@section('title', $book->title . ' - Library System')
@section('content')
    <a class="btn btn-safe" href="{{ route('books.index') }}">&larr; Back to Catalog</a>
    <div class="row g-4 mt-1">
        <div class="col-md-4">
            @include('partials.book-cover', ['book' => $book])
            @if($book->cover_credit)
                <p class="small text-secondary mt-2">Cover: {{ $book->cover_credit }}</p>
            @endif
        </div>
        <div class="col-md-8">
            <h1 class="h2">{{ $book->title }}</h1>
            <p class="lead mb-2">by {{ $book->author }}</p>
            @php($status = $book->availabilityStatus())
            @if($status === 'Available')
                <span class="badge badge-available mb-3">Available · {{ $book->availableCopiesCount() }} copy/copies left</span>
            @elseif($status === 'Reserved')
                <span class="badge badge-reserved mb-3">Reserved</span>
            @elseif($status === 'Borrowed')
                <span class="badge badge-borrowed mb-3">Borrowed</span>
            @else
                <span class="badge badge-neutral mb-3">Unavailable</span>
            @endif
            <dl class="row">
                <dt class="col-sm-3">Publication year</dt><dd class="col-sm-9">{{ $book->year_label }}</dd>
                <dt class="col-sm-3">Category</dt><dd class="col-sm-9">{{ $book->category->name ?? 'Uncategorized' }}</dd>
                <dt class="col-sm-3">Publisher</dt><dd class="col-sm-9">{{ $book->publisher ?: 'Not specified' }}</dd>
                <dt class="col-sm-3">ISBN</dt><dd class="col-sm-9">{{ $book->isbn ?: 'Not specified' }}</dd>
                <dt class="col-sm-3">Copies left</dt><dd class="col-sm-9">{{ $book->availableCopiesCount() }}</dd>
                <dt class="col-sm-3">Expected return</dt><dd class="col-sm-9">{{ $book->expectedReturnDate() ?? 'Available now' }}</dd>
            </dl>
            @if($book->synopsis)
                <h2 class="h5">Synopsis</h2>
                <p>{{ $book->synopsis }}</p>
            @endif
            @if($book->read_url)
                <a class="btn btn-positive mt-2" href="{{ $book->read_url }}" target="_blank" rel="noopener">Read free online</a>
            @endif
            <div class="d-flex flex-wrap gap-2 mt-3">
                @auth
                    @if(auth()->user()->isAdmin())
                        <a class="btn btn-primary-action" href="{{ route('books.edit', $book) }}">Edit Book</a>
                    @else
                        @php($isFavorite = \App\Models\Favorite::where('user_id', auth()->id())->where('book_id', $book->id)->exists())
                        <form method="POST" action="{{ route('favorites.toggle', $book) }}">
                            @csrf
                            <button class="btn {{ $isFavorite ? 'btn-danger' : 'btn-positive' }}" type="submit" aria-label="Favorite">
                                {{ $isFavorite ? '♥' : '♡' }} Favorite
                            </button>
                        </form>
                        @if($book->availableCopiesCount() > 0)
                            @php($alreadyBorrowed = auth()->user()->loans()->where('status','active')->whereHas('copy', fn($query) => $query->where('book_id',$book->id))->exists())
                            @php($blockedByFines = auth()->user()->fines()->where('status','unpaid')->count() >= 3 || auth()->user()->fines()->where('status','unpaid')->sum('amount') >= 100)
                            @if(!$alreadyBorrowed && !$blockedByFines)
                            <form class="confirm-action" method="POST" action="{{ route('loans.borrow', $book) }}">
                                @csrf
                                <button class="btn btn-positive" type="submit">Borrow</button>
                            </form>
                            @elseif($alreadyBorrowed)
                                <button class="btn btn-positive" type="button" disabled title="You already have an active loan for this book.">Already borrowed</button>
                            @else
                                <button class="btn btn-positive" type="button" disabled title="Pay or resolve your unpaid fines before borrowing.">Settle fines to borrow</button>
                            @endif
                        @else
                            <form class="confirm-action" method="POST" action="{{ route('reservations.store', $book) }}">
                                @csrf
                                <button class="btn btn-wait" type="submit">Join Waitlist</button>
                            </form>
                        @endif
                    @endif
                @else
                    <a class="btn btn-login" href="{{ route('login') }}">Login to borrow</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
