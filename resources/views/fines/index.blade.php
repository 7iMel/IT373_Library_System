@extends('layouts.app')
@section('title', 'Fines - Library System')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">{{ auth()->user()->isAdmin() ? 'Manage Fines' : 'My Fines' }}</h1>
        <span class="badge bg-danger fs-6">Amount owed: ₱{{ number_format($total, 2) }}</span>
    </div>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>@if(auth()->user()->isAdmin())<th>Member</th>@endif<th>Book</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($fines as $fine)
                        <tr>
                            @if(auth()->user()->isAdmin())<td>{{ $fine->user->name }}</td>@endif
                            <td class="d-flex align-items-center gap-2">
                                @include('partials.book-cover', ['book' => $fine->loan->copy->book, 'frameStyle' => 'width:48px'])
                                {{ $fine->loan->copy->book->title }}
                            </td>
                            <td>₱{{ number_format($fine->amount, 2) }}</td>
                            <td><span class="badge {{ $fine->status === 'unpaid' ? 'badge-danger' : 'badge-success' }}">{{ ucfirst($fine->status) }}</span></td>
                            <td>
                                @if(auth()->user()->isAdmin() && $fine->status === 'unpaid')
                                    <form method="POST" action="{{ route('fines.update', $fine) }}" class="d-flex gap-1">
                                        @csrf @method('PATCH')
                                        <button name="action" value="paid" class="btn btn-positive btn-sm confirm-action" type="submit">Mark Paid</button>
                                        <button name="action" value="waived" class="btn btn-wait btn-sm confirm-action" type="submit">Waive</button>
                                    </form>
                                @else -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()->isAdmin() ? 5 : 4 }}" class="text-center text-secondary py-4">No fines found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $fines->links('pagination::bootstrap-5') }}</div>
@endsection
