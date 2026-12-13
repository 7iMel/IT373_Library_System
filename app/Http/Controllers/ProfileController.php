<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $recommendations = $this->getRecommendations($user);

        return view('profile.show', compact('user', 'recommendations'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } else {
            unset($data['avatar']);
        }
        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Password changed.');
    }

    public function history(Request $request): View
    {
        $history = $request->user()->readingHistories()
            ->with('book.category')
            ->latest('read_at')
            ->paginate(12);

        return view('profile.history', compact('history'));
    }

    public function notifications(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->paginate(15);

        return view('profile.notifications', compact('notifications'));
    }

    public function recommendations(Request $request): View
    {
        $recommendations = $this->getRecommendations($request->user());

        return view('profile.recommendations', compact('recommendations'));
    }

    private function getRecommendations($user)
    {
        $categoryIds = $user->favorites()
            ->with('book.category')
            ->get()
            ->pluck('book.category_id')
            ->filter()
            ->unique();
        $query = Book::with(['category', 'copies'])->whereNull('archived_at');
        if ($categoryIds->isNotEmpty()) {
            $query->whereIn('category_id', $categoryIds);
        }

        return $query->orderByDesc('created_at')->limit(12)->get();
    }
}
