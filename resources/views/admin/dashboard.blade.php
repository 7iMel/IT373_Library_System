@extends('layouts.app')
@section('title', 'Admin Dashboard - Library System')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">Admin Dashboard</h1>
        <div class="dropdown">
            <button class="btn btn-dropdown dropdown-toggle" type="button" data-bs-toggle="dropdown">Add New</button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('books.create') }}">Book</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.categories.index') }}">Category</a></li>
                <li><a class="dropdown-item" href="{{ route('admin.members.index') }}">Member</a></li>
            </ul>
        </div>
    </div>
    <div class="row g-3 mb-4">
        @foreach([
            'Books' => $totals['books'], 'Copies' => $totals['copies'], 'Members' => $totals['members'],
            'Active loans' => $totals['active_loans'], 'Overdue loans' => $totals['overdue_loans'],
            'Unpaid fines' => '₱' . number_format($totals['unpaid_fines'], 2),
        ] as $label => $value)
            <div class="col-sm-6 col-lg-4 col-xl-2">
                <div class="card shadow-sm h-100"><div class="card-body"><div class="text-secondary small">{{ $label }}</div><strong class="fs-4">{{ $value }}</strong></div></div>
            </div>
        @endforeach
    </div>
    <div class="card shadow-sm">
        <div class="card-header"><strong>Recent Loans</strong></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Member</th><th>Book</th><th>Borrowed</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($recentLoans as $loan)
                        <tr>
                            <td>{{ $loan->user->name }}</td>
                            <td class="d-flex align-items-center gap-2">
                                @include('partials.book-cover', ['book' => $loan->copy->book, 'frameStyle' => 'width:48px'])
                                {{ $loan->copy->book->title }}
                            </td>
                            <td>{{ $loan->borrowed_at->format('M j, Y') }}</td><td>{{ $loan->due_at->format('M j, Y') }}</td>
                            <td><span class="badge {{ $loan->isOverdue() ? 'badge-overdue' : ($loan->status === 'returned' ? 'badge-neutral' : 'badge-borrowed') }}">{{ $loan->isOverdue() ? 'Overdue' : ucfirst($loan->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
