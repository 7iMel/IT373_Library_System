<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Support\ActivityLogger;
use App\Support\BookCoverManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::query()
            ->with(['category', 'copies'])
            ->whereNull('archived_at')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->search);
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhere('publisher', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category_id', $request->integer('category'));
            })
            ->when($request->filled('sort'), function ($query) use ($request) {
                match ($request->sort) {
                    'author' => $query->orderBy('author')->orderBy('title'),
                    'year_desc' => $query->orderByDesc('year'),
                    'year_asc' => $query->orderBy('year'),
                    'title_desc' => $query->orderByDesc('title'),
                    default => $query->orderBy('title'),
                };
            }, fn ($query) => $query->orderBy('title'))
            ->paginate(10)
            ->appends($request->only(['search', 'category', 'sort']));

        $categories = Category::orderBy('name')->get();

        return view('books.index', compact('books', 'categories'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('books.create', compact('categories'));
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        $copyCount = (int) ($data['copy_count'] ?? 1);
        unset($data['copy_count']);
        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'public');
        }
        $book = DB::transaction(function () use ($data, $copyCount) {
            $book = Book::create($data);
            for ($copy = 0; $copy < $copyCount; $copy++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'barcode' => 'BC-'.Str::upper(Str::random(10)),
                    'status' => 'available',
                ]);
            }

            return $book;
        });
        ActivityLogger::record('book_created', 'Created book: '.$book->title, $book);

        return redirect()->route('books.index')
            ->with('success', 'Book added.');
    }

    public function show(Book $book)
    {
        $book->load(['category', 'copies']);

        return view('books.show', compact('book'));
    }

    public function edit(Book $book)
    {
        $categories = Category::orderBy('name')->get();
        $book->load('copies');

        return view('books.edit', compact('book', 'categories'));
    }

    public function update(StoreBookRequest $request, Book $book, BookCoverManager $coverManager)
    {
        $data = $request->validated();
        unset($data['copy_count']);
        $oldCover = $book->cover;

        if ($request->hasFile('cover')) {
            try {
                $stored = $coverManager->store(
                    $request->file('cover')->get(),
                    Str::slug($book->title).'-'.Str::random(8),
                    2 * 1024 * 1024,
                );
            } catch (InvalidArgumentException|RuntimeException $exception) {
                return back()->withErrors(['cover' => $exception->getMessage()])->withInput();
            }

            $data['cover'] = $stored['path'];
        } elseif (!empty($data['cover_url'])) {
            try {
                $contents = $coverManager->download($data['cover_url'], 2 * 1024 * 1024);
                $stored = $coverManager->store(
                    $contents,
                    Str::slug($book->title).'-'.Str::random(8),
                    2 * 1024 * 1024,
                );
            } catch (InvalidArgumentException|RuntimeException $exception) {
                return back()->withErrors(['cover_url' => $exception->getMessage()])->withInput();
            }

            $data['cover'] = $stored['path'];
        } else {
            unset($data['cover']);
        }
        unset($data['cover_url']);

        $book->update($data);
        if ($oldCover && $book->cover !== $oldCover) {
            Storage::disk('public')->delete($oldCover);
        }
        ActivityLogger::record('book_updated', 'Updated book: '.$book->title, $book);

        return redirect()->route('books.index')
            ->with('success', 'Book updated.');
    }

    public function removeCover(Book $book)
    {
        $oldCover = $book->cover;
        $book->update([
            'cover' => null,
            'cover_credit' => null,
        ]);
        if ($oldCover) {
            Storage::disk('public')->delete($oldCover);
        }

        return back()->with('success', 'Cover removed.');
    }

    public function destroy(Book $book)
    {
        $title = $book->title;
        $book->delete();
        ActivityLogger::record('book_deleted', 'Deleted book: '.$title);

        return redirect()->route('books.index')
            ->with('success', 'Book deleted.');
    }

    public function archive(Book $book)
    {
        $book->update(['archived_at' => now()]);
        ActivityLogger::record('book_archived', 'Archived book: '.$book->title, $book);

        return redirect()->route('books.index')
            ->with('success', 'Book archived.');
    }

    public function restore(Book $book)
    {
        $book->update(['archived_at' => null]);

        return redirect()->route('books.index')
            ->with('success', 'Book restored.');
    }

    public function addCopy(Book $book)
    {
        BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BC-'.Str::upper(Str::random(10)),
            'status' => 'available',
        ]);

        return back()->with('success', 'Copy added.');
    }

    public function updateCopyStatus(Request $request, BookCopy $copy)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', BookCopy::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $copy->update($validated);

        return back()->with('success', 'Copy status updated.');
    }
}
