<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use App\Models\Loan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        $mostBorrowed = DB::table('loans')
            ->join('book_copies', 'loans.book_copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->select('books.id', 'books.title', 'books.cover', DB::raw('COUNT(loans.id) as loan_count'))
            ->groupBy('books.id', 'books.title', 'books.cover')
            ->orderByDesc('loan_count')
            ->limit(10)
            ->get();

        $overdue = Loan::with(['user', 'copy.book'])
            ->where('status', 'active')
            ->whereDate('due_at', '<', now())
            ->orderBy('due_at')
            ->paginate(15);

        $loansPerMonth = DB::table('loans')
            ->select(DB::raw("strftime('%Y-%m', borrowed_at) as month"), DB::raw('COUNT(*) as total'))
            ->groupBy('month')
            ->orderBy('month')
            ->limit(12)
            ->get();

        $loansPerCategory = DB::table('loans')
            ->join('book_copies', 'loans.book_copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->leftJoin('categories', 'books.category_id', '=', 'categories.id')
            ->select(DB::raw('COALESCE(categories.name, \'Uncategorized\') as category'), DB::raw('COUNT(loans.id) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $unpaidFines = Fine::with(['user', 'loan.copy.book'])->where('status', 'unpaid')->latest()->limit(20)->get();

        return view('admin.reports', compact('mostBorrowed', 'overdue', 'loansPerMonth', 'loansPerCategory', 'unpaidFines'));
    }

    public function exportOverdue(): StreamedResponse
    {
        $fileName = 'overdue-loans-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Member', 'Email', 'Book', 'Due Date', 'Status']);
            Loan::with(['user', 'copy.book'])
                ->where('status', 'active')
                ->whereDate('due_at', '<', now())
                ->chunkById(200, function ($loans) use ($handle) {
                    foreach ($loans as $loan) {
                        fputcsv($handle, [
                            $loan->user->name,
                            $loan->user->email,
                            $loan->copy->book->title,
                            $loan->due_at->format('Y-m-d'),
                            'Overdue',
                        ]);
                    }
                });
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }
}
