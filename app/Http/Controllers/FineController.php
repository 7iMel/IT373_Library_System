<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FineController extends Controller
{
    public function index(Request $request): View
    {
        $fines = $request->user()->isAdmin()
            ? Fine::with(['user', 'loan.copy.book'])->latest()->paginate(15)
            : $request->user()->fines()->with('loan.copy.book')->latest()->paginate(15);
        $total = $request->user()->isAdmin()
            ? Fine::where('status', 'unpaid')->sum('amount')
            : $request->user()->fines()->where('status', 'unpaid')->sum('amount');

        return view('fines.index', compact('fines', 'total'));
    }

    public function update(Request $request, Fine $fine): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }
        $validated = $request->validate([
            'action' => ['required', 'in:paid,waived'],
        ]);
        $fine->update([
            'status' => $validated['action'],
            'paid_at' => $validated['action'] === 'paid' ? now() : null,
            'waived_at' => $validated['action'] === 'waived' ? now() : null,
        ]);

        return back()->with('success', $validated['action'] === 'paid'
            ? 'Fine marked as paid.'
            : 'Fine marked as waived.');
    }
}
