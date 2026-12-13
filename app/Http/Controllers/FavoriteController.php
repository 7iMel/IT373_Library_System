<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Favorite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $favorites = $request->user()->favorites()
            ->with('book.category')
            ->latest()
            ->paginate(12);

        return view('favorites.index', compact('favorites'));
    }

    public function toggle(Request $request, Book $book): RedirectResponse
    {
        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('book_id', $book->id)
            ->first();
        if ($favorite) {
            $favorite->delete();

            return back()->with('success', 'Removed from favorites.');
        }
        Favorite::create([
            'user_id' => $request->user()->id,
            'book_id' => $book->id,
        ]);

        return back()->with('success', 'Added to favorites.');
    }
}
