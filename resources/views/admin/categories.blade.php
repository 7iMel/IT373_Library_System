@extends('layouts.app')
@section('title', 'Manage Categories - Library System')
@section('content')
    <h1 class="h2 mb-3">Manage Categories</h1>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.categories.store') }}" class="d-flex gap-2">
                @csrf
                <input class="form-control" name="name" placeholder="New category name" required>
                <button class="btn btn-primary-action" type="submit">Add Category</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Name</th><th>Books</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach($categories as $category)
                        <tr>
                            <td>
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="d-flex gap-2">
                                    @csrf @method('PATCH')
                                    <input class="form-control form-control-sm" name="name" value="{{ $category->name }}" required>
                                    <button class="btn btn-primary-action btn-sm" type="submit">Save</button>
                                </form>
                            </td>
                            <td>{{ $category->books_count }}</td>
                            <td>
                                <form class="confirm-delete" method="POST" action="{{ route('admin.categories.destroy', $category) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
@endsection
