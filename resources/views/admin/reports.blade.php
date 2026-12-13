@extends('layouts.app')
@section('title', 'Reports - Library System')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h2 mb-0">Reports</h1>
        <a class="btn btn-safe" href="{{ route('admin.reports.overdue.csv') }}">Export Overdue CSV</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100"><div class="card-header"><strong>Most Borrowed Books</strong></div><div class="table-responsive"><table class="table mb-0"><tbody>@foreach($mostBorrowed as $row)<tr><td class="d-flex align-items-center gap-2">@include('partials.book-cover', ['book' => $row, 'frameStyle' => 'width:48px']){{ $row->title }}</td><td class="text-end">{{ $row->loan_count }} loans</td></tr>@endforeach</tbody></table></div></div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm h-100"><div class="card-header"><strong>Loans per Category</strong></div><div class="table-responsive"><table class="table mb-0"><tbody>@foreach($loansPerCategory as $row)<tr><td>{{ $row->category }}</td><td class="text-end">{{ $row->total }} loans</td></tr>@endforeach</tbody></table></div></div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm"><div class="card-header"><strong>Loans per Month</strong></div><div class="table-responsive"><table class="table mb-0"><tbody>@foreach($loansPerMonth as $row)<tr><td>{{ $row->month }}</td><td class="text-end">{{ $row->total }} loans</td></tr>@endforeach</tbody></table></div></div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm"><div class="card-header"><strong>Overdue Loans</strong></div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Member</th><th>Book</th><th>Due</th></tr></thead><tbody>@foreach($overdue as $loan)<tr><td>{{ $loan->user->name }}</td><td class="d-flex align-items-center gap-2">@include('partials.book-cover', ['book' => $loan->copy->book, 'frameStyle' => 'width:48px']){{ $loan->copy->book->title }}</td><td>{{ $loan->due_at->format('M j, Y') }}</td></tr>@endforeach</tbody></table></div></div>
        </div>
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header"><strong>Loans per Month</strong></div>
                <div class="card-body">
                    @php($monthMax = max(1, collect($loansPerMonth)->max('total')))
                    @foreach($loansPerMonth as $row)
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div style="width:90px">{{ $row->month }}</div>
                            <div class="flex-grow-1 bg-light rounded" style="height:18px">
                                <div class="bg-success rounded" style="height:18px;width:{{ max(3, ($row->total / $monthMax) * 100) }}%"></div>
                            </div>
                            <strong style="width:40px">{{ $row->total }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
