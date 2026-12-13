@extends('layouts.app')
@section('title', 'Activity Log - Library System')
@section('content')
    <h1 class="h2 mb-3">Activity Log</h1>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Description</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr><td>{{ $log->created_at->format('M j, Y g:i A') }}</td><td>{{ $log->user->name ?? 'System' }}</td><td><code>{{ $log->action }}</code></td><td>{{ $log->description }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">No activity recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
@endsection
