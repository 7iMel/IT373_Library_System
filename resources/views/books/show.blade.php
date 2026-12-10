@extends('layouts.app')
@section('title', $book->title)
@section('content')
    <h1>{{ $book->title }}</h1>
    @if ($book->cover)
        <img src="{{ asset('storage/' . $book->cover) }}" alt="{{ $book->title }}" width="120">
    @endif

    <p>By {{ $book->author }}, {{ $book->year }}</p>
    <a href="{{ route('books.edit', $book) }}">Edit this book</a>
@endsection
