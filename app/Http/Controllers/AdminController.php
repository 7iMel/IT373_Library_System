<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $totals = [
            'books' => Book::whereNull('archived_at')->count(),
            'copies' => BookCopy::count(),
            'members' => User::where('role', 'user')->whereNull('deactivated_at')->count(),
            'active_loans' => Loan::where('status', 'active')->count(),
            'overdue_loans' => Loan::where('status', 'active')->whereDate('due_at', '<', now())->count(),
            'unpaid_fines' => Fine::where('status', 'unpaid')->sum('amount'),
        ];
        $recentLoans = Loan::with(['user', 'copy.book'])->latest('borrowed_at')->limit(8)->get();

        return view('admin.dashboard', compact('totals', 'recentLoans'));
    }

    public function activity(Request $request): View
    {
        $logs = ActivityLog::with('user')->latest()->paginate(20);

        return view('admin.activity', compact('logs'));
    }
}
