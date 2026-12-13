<?php

namespace App\Http\Controllers;

use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use App\Support\ActivityLogger;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ScanController extends Controller
{
    public function page(Request $request): View
    {
        $copy = null;
        $member = null;
        if ($request->filled('barcode')) {
            $copy = BookCopy::with('book')->where('barcode', $request->string('barcode')->trim()->toString())->first();
        }
        if ($request->filled('email')) {
            $member = User::where('email', $request->string('email')->trim()->toString())->first();
        }

        return view('admin.scan', compact('copy', 'member'));
    }

    public function process(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
            'member_email' => ['required', 'email'],
            'action' => ['required', 'in:checkout,checkin'],
        ]);

        $copy = BookCopy::with('book')->where('barcode', trim($data['barcode']))->first();
        if (! $copy) {
            return back()->withInput()->with('error', 'Copy barcode not found.');
        }
        $member = User::where('email', trim($data['member_email']))->first();
        if (! $member) {
            return back()->withInput()->with('error', 'Member email not found.');
        }
        if ($member->deactivated_at) {
            return back()->withInput()->with('error', 'This member account is deactivated.');
        }

        if ($data['action'] === 'checkout') {
            try {
                DB::transaction(function () use ($copy, $member) {
                    $copy = BookCopy::whereKey($copy->id)->lockForUpdate()->first();
                    if ($copy->status !== 'available') {
                        throw new \RuntimeException('This copy is not available.');
                    }
                    if ($member->loans()->where('status', 'active')->count() >= 5) {
                        throw new \RuntimeException('This member has reached the five-active-loan limit.');
                    }
                    Loan::create([
                        'user_id' => $member->id,
                        'book_copy_id' => $copy->id,
                        'borrowed_at' => now()->toDateString(),
                        'due_at' => now()->addDays(14)->toDateString(),
                        'status' => 'active',
                    ]);
                    $copy->update(['status' => 'borrowed']);
                });
                ActivityLogger::record('admin_checkout', 'Admin checked out copy '.$copy->barcode.' to '.$member->name, $copy);

                return redirect()->route('admin.scan')->with('success', 'Copy checked out successfully.');
            } catch (\RuntimeException $exception) {
                return back()->withInput()->with('error', $exception->getMessage());
            }
        }

        $loan = Loan::where('book_copy_id', $copy->id)->where('status', 'active')->first();
        if (! $loan || $loan->user_id !== $member->id) {
            return back()->withInput()->with('error', 'This copy has no active loan for the entered member.');
        }

        DB::transaction(function () use ($loan, $copy) {
            $copy = BookCopy::whereKey($copy->id)->lockForUpdate()->first();
            $loan->update(['returned_at' => now()->toDateString(), 'status' => 'returned']);
            $copy->update(['status' => 'available']);

            if ($loan->due_at->isPast()) {
                Fine::firstOrCreate(
                    ['loan_id' => $loan->id],
                    [
                        'user_id' => $loan->user_id,
                        'amount' => max(1, $loan->due_at->diffInDays(now(), false)) * 5,
                        'status' => 'unpaid',
                    ],
                );
            }

            $reservation = Reservation::where('book_id', $copy->book_id)
                ->where('status', 'waiting')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();
            if ($reservation) {
                $copy->update(['status' => 'reserved']);
                $reservation->update([
                    'status' => 'ready',
                    'ready_at' => now(),
                    'expires_at' => now()->addDays(3),
                ]);
            }
        });
        ActivityLogger::record('admin_checkin', 'Admin checked in copy '.$copy->barcode.' from '.$member->name, $copy);

        return redirect()->route('admin.scan')->with('success', 'Copy checked in successfully.');
    }

    public function qr(BookCopy $copy): SymfonyResponse
    {
        $qr = (new QRCode)->render($copy->barcode);
        if (str_starts_with($qr, 'data:image/svg+xml;base64,')) {
            $qr = base64_decode(substr($qr, strlen('data:image/svg+xml;base64,')));
        }

        return response($qr, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'inline; filename="'.$copy->barcode.'.svg"',
        ]);
    }

    public function label(BookCopy $copy): View
    {
        $copy->load('book');

        return view('admin.copy-label', compact('copy'));
    }
}
