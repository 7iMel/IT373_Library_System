<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Reservation;
use App\Notifications\LibraryNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $reservations = $request->user()->reservations()
            ->with('book.category')
            ->latest()
            ->paginate(10);

        return view('reservations.index', compact('reservations'));
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $user = $request->user();
        if ($book->reservations()->where('user_id', $user->id)->whereIn('status', ['waiting', 'ready'])->exists()) {
            return back()->with('error', 'You are already on this reservation waitlist.');
        }

        $reservation = $book->reservations()
            ->where('user_id', $user->id)
            ->first();
        if ($reservation) {
            $reservation->update([
                'status' => 'waiting',
                'ready_at' => null,
                'expires_at' => null,
            ]);
        } else {
            $reservation = Reservation::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'status' => 'waiting',
            ]);
        }

        $availableCopy = $book->copies()->where('status', 'available')->first();
        if ($availableCopy) {
            $availableCopy->update(['status' => 'reserved']);
            $reservation->update([
                'status' => 'ready',
                'ready_at' => now(),
                'expires_at' => now()->addDays(3),
            ]);
            $user->notify(new LibraryNotification(
                'Reservation ready',
                $book->title.' is ready for pickup.',
                route('reservations.index'),
            ));

            return back()->with('success', 'The book is reserved for you for 3 days.');
        }

        $position = Reservation::where('book_id', $book->id)
            ->where('status', 'waiting')
            ->count();
        $user->notify(new LibraryNotification(
            'Reservation added',
            'You joined the waitlist for '.$book->title.'. Queue position: '.$position,
            route('reservations.index'),
        ));

        return back()->with('success', 'Added to the reservation waitlist.');
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        if ($reservation->user_id !== $request->user()->id) {
            abort(403);
        }
        DB::transaction(function () use ($reservation) {
            $wasReady = $reservation->status === 'ready';
            $reservation->update(['status' => 'cancelled']);
            $copy = $reservation->book->copies()
                ->where('status', 'reserved')
                ->first();
            if ($wasReady && $copy) {
                $copy->update(['status' => 'available']);
            }
            $next = Reservation::where('book_id', $reservation->book_id)
                ->where('status', 'waiting')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();
            if ($next) {
                $copy = $reservation->book->copies()->where('status', 'available')->first();
                if ($copy) {
                    $copy->update(['status' => 'reserved']);
                    $next->update([
                        'status' => 'ready',
                        'ready_at' => now(),
                        'expires_at' => now()->addDays(3),
                    ]);
                    $next->user->notify(new LibraryNotification(
                        'Reservation ready',
                        $reservation->book->title.' is ready for pickup.',
                        route('reservations.index'),
                    ));
                }
            }
        });

        return back()->with('success', 'Reservation cancelled.');
    }
}
