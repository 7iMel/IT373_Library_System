@extends('layouts.app')
@section('title', 'Notifications - Library System')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">Notifications</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-positive" type="submit">Mark all as read</button></form>
    </div>
    <div class="list-group">
        @forelse($notifications as $notification)
            <a class="list-group-item list-group-item-action {{ $notification->read_at ? '' : 'active' }}" href="{{ $notification->data['url'] ?? route('loans.index') }}">
                <strong>{{ $notification->data['title'] ?? 'Library System' }}</strong>
                <div>{{ $notification->data['message'] ?? '' }}</div>
                <small>{{ $notification->created_at->diffForHumans() }}</small>
            </a>
        @empty
            <div class="list-group-item text-secondary">No notifications.</div>
        @endforelse
    </div>
    <div class="mt-3">{{ $notifications->links('pagination::bootstrap-5') }}</div>
@endsection
