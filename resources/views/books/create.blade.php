@extends('layouts.app')
@section('title', 'Add Book - Library System')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">Add a Book</h1>
        <a class="btn btn-safe" href="{{ route('books.index') }}">Back to Catalog</a>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="title">Title</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title') }}" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="author">Author</label>
                        <input class="form-control @error('author') is-invalid @enderror" id="author" name="author" value="{{ old('author') }}" required>
                        @error('author')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="isbn">ISBN</label>
                        <input class="form-control @error('isbn') is-invalid @enderror" id="isbn" name="isbn" value="{{ old('isbn') }}">
                        @error('isbn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="publisher">Publisher</label>
                        <input class="form-control" id="publisher" name="publisher" value="{{ old('publisher') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="year">Year</label>
                        <input class="form-control" id="year" type="number" name="year" value="{{ old('year') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="copy_count">Copies</label>
                        <input class="form-control" id="copy_count" type="number" min="1" max="100" name="copy_count" value="{{ old('copy_count', 1) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="category_id">Category</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">Choose a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cover">Cover photo</label>
                        <input class="form-control" id="cover" type="file" name="cover" accept="image/*">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="synopsis">Synopsis</label>
                        <textarea class="form-control" id="synopsis" name="synopsis" rows="5">{{ old('synopsis') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="read_url">Read free online URL</label>
                        <input class="form-control @error('read_url') is-invalid @enderror" id="read_url" type="url" name="read_url" value="{{ old('read_url') }}">
                        @error('read_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button class="btn btn-primary-action mt-3" type="submit">Save Book</button>
            </form>
        </div>
    </div>
@endsection
