@extends('layouts.app')
@section('title', 'Manage Loans - Library System')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">Manage Loans</h1>
        <form method="GET" action="{{ route('admin.loans') }}">
            <select class="form-select" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="returned" @selected(request('status') === 'returned')>Returned</option>
            </select>
        </form>
    </div>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td>{{ $loan->user->name }}</td>
                            <td class="d-flex align-items-center gap-2">
                                @include('partials.book-cover', ['book' => $loan->copy->book, 'frameStyle' => 'width:48px'])
                                {{ $loan->copy->book->title }}
                            </td>
                            <td>{{ $loan->borrowed_at->format('M j, Y') }}</td>
                            <td>{{ $loan->due_at->format('M j, Y') }}</td>
                            <td><span class="badge {{ $loan->isOverdue() ? 'badge-overdue' : ($loan->status === 'returned' ? 'badge-neutral' : 'badge-borrowed') }}">{{ $loan->isOverdue() ? 'Overdue' : ucfirst($loan->status) }}</span></td>
                            <td>
                                @if($loan->status === 'active')
                                    <form class="confirm-action" method="POST" action="{{ route('loans.return', $loan) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-positive btn-sm" type="submit">Return</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $loans->links('pagination::bootstrap-5') }}</div>
@endsection
