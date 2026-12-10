@extends('layouts.app')
@section('title', 'Books')
@section('content')
    <h1>Books</h1>
    <a href="{{ route('books.create') }}" role="button">Add Book</a>
    <form method="GET" action="{{ route('books.index') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title or author">
        <button type="submit">Search</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Cover</th>
                <th>Title</th>
                <th>Author</th>
                <th>Year</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($books as $book)
                <tr>
                    <td>
                        @if ($book->cover)
                            <img src="{{ asset('storage/' . $book->cover) }}" alt="{{ $book->title }}" width="60">
                        @endif
                    </td>

                    <td><a href="{{ route('books.show', $book) }}">{{ $book->title }}</a></td>
                    <td>{{ $book->author }}</td>
                    <td>{{ $book->year }}</td>
                    <td>
                        <a href="{{ route('books.edit', $book) }}">Edit</a>
                        @if (auth()->user()->isAdmin())
                            <form method="POST" action="{{ route('books.destroy', $book) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Delete</button>
                            </form>
                        @endif

                    </td>
                </tr>
            @endforeach

        </tbody>
    </table>
    {{ $books->links('pagination::bootstrap-4') }}
@endsection
