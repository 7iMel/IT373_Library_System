@extends('layouts.app')
@section('title', 'My Reservations - Library System')
@section('content')
    <h1 class="h2 mb-3">My Reservations</h1>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Book</th><th>Status</th><th>Queue position</th><th>Action</th></tr></thead>
                <tbody>
                    @foreach($reservations as $reservation)
                        <tr>
                            <td class="d-flex align-items-center gap-2">
                                @include('partials.book-cover', ['book' => $reservation->book, 'frameStyle' => 'width:48px'])
                                {{ $reservation->book->title }}
                            </td>
                            <td>
                                @if($reservation->status === 'ready')
                                    <span class="badge badge-success">Ready for pickup</span>
                                @elseif($reservation->status === 'waiting')
                                    <span class="badge badge-warning">Waiting</span>
                                @else
                                    <span class="badge badge-neutral">{{ ucfirst($reservation->status) }}</span>
                                @endif
                            </td>
                            <td>
                                @if($reservation->status === 'waiting')
                                    {{ \App\Models\Reservation::where('book_id', $reservation->book_id)->where('status', 'waiting')->where('created_at', '<=', $reservation->created_at)->count() }}
                                @else -
                                @endif
                            </td>
                            <td>
                                @if(in_array($reservation->status, ['waiting', 'ready'], true))
                                    <form class="confirm-delete" method="POST" action="{{ route('reservations.cancel', $reservation) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-wait btn-sm" type="submit">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $reservations->links('pagination::bootstrap-5') }}</div>
@endsection
