@extends('layouts.app')
@section('title', 'Edit ' . $book->title . ' - Library System')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">Edit Book</h1>
        <a class="btn btn-safe" href="{{ route('books.show', $book) }}">View Book</a>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('books.update', $book) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="title">Title</label>
                        <input class="form-control" id="title" name="title" value="{{ old('title', $book->title) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="author">Author</label>
                        <input class="form-control" id="author" name="author" value="{{ old('author', $book->author) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="isbn">ISBN</label>
                        <input class="form-control @error('isbn') is-invalid @enderror" id="isbn" name="isbn" value="{{ old('isbn', $book->isbn) }}">
                        @error('isbn')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="publisher">Publisher</label>
                        <input class="form-control" id="publisher" name="publisher" value="{{ old('publisher', $book->publisher) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="year">Year</label>
                        <input class="form-control" id="year" type="number" name="year" value="{{ old('year', $book->year) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Copy count</label>
                        <input class="form-control" type="text" value="{{ $book->copies()->count() }}" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="category_id">Category</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">Choose a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $book->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label d-block">Current cover preview</label>
                        <div class="mb-3" style="width:120px">
                            <div id="coverPreview">
                                @include('partials.book-cover', ['book' => $book])
                            </div>
                        </div>
                        <label class="form-label" for="cover">Upload a new cover</label>
                        <input class="form-control @error('cover') is-invalid @enderror" id="cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">JPG, PNG, or WebP; maximum 2 MB.</div>
                        <label class="form-label mt-3" for="cover_url">Paste image URL</label>
                        <input class="form-control @error('cover_url') is-invalid @enderror" id="cover_url" type="url" name="cover_url" value="{{ old('cover_url') }}">
                        @error('cover_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Update the book to download and save this image.</div>
                        <label class="form-label mt-3" for="cover_credit">Cover credit / license</label>
                        <input class="form-control @error('cover_credit') is-invalid @enderror" id="cover_credit" name="cover_credit" value="{{ old('cover_credit', $book->cover_credit) }}" maxlength="2048">
                        @error('cover_credit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="synopsis">Synopsis</label>
                        <textarea class="form-control" id="synopsis" name="synopsis" rows="5">{{ old('synopsis', $book->synopsis) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="read_url">Read free online URL</label>
                        <input class="form-control @error('read_url') is-invalid @enderror" id="read_url" type="url" name="read_url" value="{{ old('read_url', $book->read_url) }}">
                        @error('read_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button class="btn btn-primary-action mt-3" type="submit">Update Book</button>
            </form>
            @if($book->cover)
                <form class="confirm-delete mt-3" method="POST" action="{{ route('books.cover.destroy', $book) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm" type="submit">Remove cover</button>
                </form>
            @endif
        </div>
    </div>

    <script>
        let coverPreviewUrl = null;
        document.getElementById('cover')?.addEventListener('change', function (event) {
            const file = event.target.files[0];
            if (!file) return;

            const preview = document.getElementById('coverPreview');
            if (coverPreviewUrl) URL.revokeObjectURL(coverPreviewUrl);
            coverPreviewUrl = URL.createObjectURL(file);
            const frame = document.createElement('div');
            frame.className = 'book-cover-frame rounded shadow-sm overflow-hidden';
            const image = document.createElement('img');
            image.className = 'book-cover-image';
            image.alt = {{ \Illuminate\Support\Js::from('Cover of '.$book->title) }};
            image.src = coverPreviewUrl;
            frame.append(image);
            preview.replaceChildren(frame);
        });
    </script>

    <div class="card shadow-sm mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Inventory Copies</strong>
            <form method="POST" action="{{ route('books.copies.store', $book) }}">
                @csrf
                <button class="btn btn-positive btn-sm" type="submit">Add Copy</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Barcode</th><th>Status</th><th>Notes</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach($book->copies as $copy)
                        <tr>
                            <td>
                                <code>{{ $copy->barcode }}</code>
                                <a class="btn btn-safe btn-sm ms-2" href="{{ route('admin.copies.label', $copy) }}" target="_blank">Print label</a>
                            </td>
                            <td><span class="badge {{ $copy->status === 'available' ? 'badge-available' : ($copy->status === 'borrowed' ? 'badge-borrowed' : ($copy->status === 'reserved' ? 'badge-reserved' : 'badge-neutral')) }}">{{ ucfirst($copy->status) }}</span></td>
                            <td>{{ $copy->notes ?: '-' }}</td>
                            <td>
                                <form method="POST" action="{{ route('copies.status.update', $copy) }}" class="d-flex gap-1">
                                    @csrf @method('PATCH')
                                    <select class="form-select form-select-sm" name="status">
                                        @foreach(\App\Models\BookCopy::STATUSES as $status)
                                            <option value="{{ $status }}" @selected($copy->status === $status)>{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                    <input class="form-control form-control-sm" name="notes" value="{{ $copy->notes }}" placeholder="Notes">
                                    <button class="btn btn-primary-action btn-sm" type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
