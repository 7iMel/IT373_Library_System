@extends('layouts.app')
@section('title', 'My Loans - Library System')
@section('content')
    <h1 class="h2 mb-3">My Loans</h1>
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ !request('tab') || request('tab') === 'current' ? 'active' : '' }}" href="{{ route('loans.index', ['tab' => 'current']) }}">Current</a></li>
        <li class="nav-item"><a class="nav-link {{ request('tab') === 'overdue' ? 'active' : '' }}" href="{{ route('loans.index', ['tab' => 'overdue']) }}">Overdue</a></li>
        <li class="nav-item"><a class="nav-link {{ request('tab') === 'history' ? 'active' : '' }}" href="{{ route('loans.index', ['tab' => 'history']) }}">History</a></li>
    </ul>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Book</th><th>Due date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($loans as $loan)
                        @php($overdue = $loan->isOverdue())
                        <tr>
                            <td class="d-flex align-items-center gap-2">
                                @include('partials.book-cover', ['book' => $loan->copy->book, 'frameStyle' => 'width:48px'])
                                <div>
                                <strong>{{ $loan->copy->book->title }}</strong>
                                <div class="small text-secondary">{{ $loan->copy->barcode }}</div>
                                </div>
                            </td>
                            <td>{{ $loan->due_at->format('M j, Y') }}</td>
                            <td>
                                @if($loan->status === 'returned')
                                    <span class="badge badge-neutral">Returned</span>
                                @elseif($overdue)
                                    <span class="badge badge-overdue">Overdue</span>
                                @else
                                    <span class="badge badge-warning">Due soon / Active</span>
                                @endif
                            </td>
                            <td>
                                @if($loan->status === 'active')
                                    <div class="d-flex gap-1">
                                        <form class="confirm-action" method="POST" action="{{ route('loans.renew', $loan) }}">
                                            @csrf @method('PATCH')
                                            @php($hasReadyReservation = \App\Models\Reservation::where('book_id', $loan->copy->book_id)->where('status', 'ready')->exists())
                                            @php($renewBlocked = $loan->renewals >= 2 || $overdue || $loan->copy->status === 'reserved' || $hasReadyReservation)
                                            @php($renewBlockedTitle = $loan->renewals >= 2 ? 'Maximum renewals reached.' : ($overdue ? 'Overdue loans cannot be renewed.' : 'A reservation is waiting for this book.'))
                                            <button class="btn btn-positive btn-sm" type="submit" @disabled($renewBlocked) @if($renewBlocked) title="{{ $renewBlockedTitle }}" @endif>Renew</button>
                                        </form>
                                        <form class="confirm-action" method="POST" action="{{ route('loans.return', $loan) }}">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-positive btn-sm" type="submit">Return</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">No loans found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $loans->links('pagination::bootstrap-5') }}</div>
@endsection
