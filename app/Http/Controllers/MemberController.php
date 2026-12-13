<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $members = User::when($request->filled('search'), function ($query) use ($request) {
            $search = $request->string('search')->toString();
            $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
        })->latest()->paginate(15)->withQueryString();

        return view('admin.members', compact('members'));
    }

    public function updateRole(Request $request, User $member): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', 'in:admin,user']]);
        $member->update(['role' => $data['role']]);
        ActivityLogger::record('role_changed', 'Changed role for '.$member->name.' to '.$member->role, $member);

        return back()->with('success', 'Member role updated.');
    }

    public function deactivate(User $member): RedirectResponse
    {
        $member->update(['deactivated_at' => now()]);
        ActivityLogger::record('member_deactivated', 'Deactivated member: '.$member->name, $member);

        return back()->with('success', 'Member deactivated.');
    }

    public function activate(User $member): RedirectResponse
    {
        $member->update(['deactivated_at' => null]);
        ActivityLogger::record('member_activated', 'Activated member: '.$member->name, $member);

        return back()->with('success', 'Member activated.');
    }
}
