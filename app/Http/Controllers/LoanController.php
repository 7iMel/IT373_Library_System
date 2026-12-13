<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\ReadingHistory;
use App\Models\Reservation;
use App\Notifications\LibraryNotification;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function borrow(Request $request, Book $book): RedirectResponse
    {
        $user = $request->user();
        try {
            DB::transaction(function () use ($user, $book) {
                $copy = $book->copies()
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->first();

                if (! $copy) {
                    throw new \RuntimeException('No copies are currently available.');
                }

                if ($user->loans()->where('status', 'active')->count() >= 5) {
                    throw new \RuntimeException('You have reached the five-active-loan limit.');
                }

                $unpaidFineCount = $user->fines()->where('status', 'unpaid')->count();
                $unpaidFineTotal = (float) $user->fines()->where('status', 'unpaid')->sum('amount');
                if ($unpaidFineCount >= 3 || $unpaidFineTotal >= 100) {
                    throw new \RuntimeException('Please settle your unpaid fines before borrowing.');
                }

                $alreadyBorrowing = $user->loans()
                    ->where('status', 'active')
                    ->whereHas('copy', fn ($query) => $query->where('book_id', $book->id))
                    ->exists();
                if ($alreadyBorrowing) {
                    throw new \RuntimeException('You already have this book on loan.');
                }

                Loan::create([
                    'user_id' => $user->id,
                    'book_copy_id' => $copy->id,
                    'borrowed_at' => now()->toDateString(),
                    'due_at' => now()->addDays(14)->toDateString(),
                    'status' => 'active',
                ]);
                $copy->update(['status' => 'borrowed']);
                ActivityLogger::record('loan_borrowed', 'Borrowed copy '.$copy->barcode, $copy);
            });
        } catch (\RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Book borrowed successfully.');
    }

    public function renew(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->user_id !== $request->user()->id) {
            abort(403);
        }
        if ($loan->status !== 'active' || $loan->renewals >= 2) {
            return back()->with('error', 'This loan cannot be renewed.');
        }
        if ($loan->isOverdue()) {
            return back()->with('error', 'Overdue loans must be returned before renewal.');
        }
        if ($loan->copy->status === 'reserved'
            || Reservation::where('book_id', $loan->copy->book_id)
                ->where('status', 'ready')
                ->exists()) {
            return back()->with('error', 'This loan cannot be renewed because the book is reserved.');
        }

        $loan->update([
            'due_at' => $loan->due_at->addDays(14),
            'renewals' => $loan->renewals + 1,
        ]);
        ActivityLogger::record('loan_renewed', 'Renewed loan for copy '.$loan->copy->barcode, $loan);

        return back()->with('success', 'Loan renewed. The new due date is '.$loan->due_at->format('M j, Y').'.');
    }

    public function return(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        DB::transaction(function () use ($loan) {
            $loan->lockForUpdate();
            $loan->update([
                'returned_at' => now()->toDateString(),
                'status' => 'returned',
            ]);
            $copy = $loan->copy()->lockForUpdate()->first();
            ReadingHistory::create([
                'user_id' => $loan->user_id,
                'book_id' => $copy->book_id,
                'read_at' => now(),
            ]);
            $copy->update(['status' => 'available']);
            ActivityLogger::record('loan_returned', 'Returned copy '.$copy->barcode, $copy);

            if ($loan->due_at->isPast()) {
                $daysLate = $loan->due_at->diffInDays(now(), false);
                $amount = max(1, $daysLate) * 5;
                Fine::firstOrCreate(
                    ['loan_id' => $loan->id],
                    [
                        'user_id' => $loan->user_id,
                        'amount' => $amount,
                        'status' => 'unpaid',
                    ],
                );
            }

            $nextReservation = Reservation::where('book_id', $copy->book_id)
                ->where('status', 'waiting')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();
            if ($nextReservation) {
                $copy->update(['status' => 'reserved']);
                $nextReservation->update([
                    'status' => 'ready',
                    'ready_at' => now(),
                    'expires_at' => now()->addDays(3),
                ]);
                $nextReservation->user->notify(new LibraryNotification(
                    'Reservation ready',
                    'A copy of your reserved book is ready for pickup.',
                    route('reservations.index'),
                ));
            }
        });

        return back()->with('success', 'Book returned successfully.');
    }

    public function adminIndex(Request $request): View
    {
        $loans = Loan::with(['user', 'copy.book'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->latest('borrowed_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.loans', compact('loans'));
    }

    public function index(Request $request): View
    {
        $dueSoonLoans = $request->user()->loans()
            ->where('status', 'active')
            ->whereBetween('due_at', [now()->toDateString(), now()->addDays(3)->toDateString()])
            ->get();
        foreach ($dueSoonLoans as $dueSoonLoan) {
            $alreadySent = $request->user()->notifications()
                ->where('type', LibraryNotification::class)
                ->where('data', 'like', '%'.$dueSoonLoan->id.'%')
                ->exists();
            if (! $alreadySent) {
                $request->user()->notify(new LibraryNotification(
                    'Loan due soon',
                    'Your loan is due on '.$dueSoonLoan->due_at->format('M j, Y').'.',
                    route('loans.index'),
                ));
            }
        }
        $tab = $request->string('tab')->toString();
        $loans = $request->user()->loans()
            ->with('copy.book')
            ->when($tab === 'current', fn ($query) => $query->where('status', 'active'))
            ->when($tab === 'overdue', fn ($query) => $query->where('status', 'active')->whereDate('due_at', '<', now()))
            ->when($tab === 'history', fn ($query) => $query->where('status', 'returned'))
            ->when(! in_array($tab, ['current', 'overdue', 'history'], true), fn ($query) => $query->where('status', 'active'))
            ->latest('borrowed_at')
            ->paginate(10)
            ->withQueryString();

        return view('loans.index', compact('loans', 'tab'));
    }
}
