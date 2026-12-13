@extends('layouts.app')
@section('title', 'Manage Members - Library System')
@section('content')
    <h1 class="h2 mb-3">Manage Members</h1>
    <form method="GET" action="{{ route('admin.members.index') }}" class="mb-3 d-flex gap-2">
        <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search name or email">
        <button class="btn btn-primary-action" type="submit">Search</button>
    </form>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Member</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach($members as $member)
                        <tr>
                            <td>{{ $member->name }}</td><td>{{ $member->email }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.members.role', $member) }}">
                                    @csrf @method('PATCH')
                                    <select class="form-select form-select-sm" name="role" onchange="this.form.submit()">
                                        <option value="user" @selected($member->role === 'user')>User</option>
                                        <option value="admin" @selected($member->role === 'admin')>Admin</option>
                                    </select>
                                </form>
                            </td>
                            <td><span class="badge {{ $member->deactivated_at ? 'badge-neutral' : 'badge-available' }}">{{ $member->deactivated_at ? 'Deactivated' : 'Active' }}</span></td>
                            <td>
                                @if($member->deactivated_at)
                                    <form method="POST" action="{{ route('admin.members.activate', $member) }}">@csrf @method('PATCH')<button class="btn btn-positive btn-sm" type="submit">Activate</button></form>
                                @else
                                    <form class="confirm-delete" method="POST" action="{{ route('admin.members.deactivate', $member) }}">@csrf @method('PATCH')<button class="btn btn-danger btn-sm" type="submit">Deactivate</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $members->links('pagination::bootstrap-5') }}</div>
@endsection
