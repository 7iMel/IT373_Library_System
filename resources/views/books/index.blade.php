@extends('layouts.app')
@section('title', 'Catalog - Library System')
@push('styles')
    <style>
        .catalog-filter-menu {
            width: 100%;
            min-width: 100%;
            max-height: 260px;
            overflow-y: auto;
            border-radius: .5rem;
            box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .15);
            font-size: .9rem;
        }

        .catalog-filter-menu .dropdown-item {
            min-height: 44px;
            padding: .4rem .75rem;
        }

        .catalog-filter-menu .dropdown-item:not(.active):hover,
        .catalog-filter-menu .dropdown-item:not(.active):focus {
            background: #e9ecef;
            color: #212529;
        }

        .catalog-filter-menu .dropdown-item.active,
        .catalog-filter-menu .dropdown-item[aria-checked="true"] {
            background: #000;
            color: #fff;
        }
    </style>
@endpush
@section('content')
    @php
        $selectedCategory = $categories->first(fn ($category) => (string) $category->id === (string) request('category'));
        $sortOptions = [
            ['value' => 'title', 'label' => 'Title A-Z'],
            ['value' => 'title_desc', 'label' => 'Title Z-A'],
            ['value' => 'author', 'label' => 'Author'],
            ['value' => 'year_desc', 'label' => 'Newest year'],
            ['value' => 'year_asc', 'label' => 'Oldest year'],
        ];
        $selectedSort = collect($sortOptions)->firstWhere('value', request('sort')) ?? $sortOptions[0];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h2 mb-0">Catalog</h1>
        @auth
            @if(auth()->user()->isAdmin())
                <a class="btn btn-primary-action" href="{{ route('books.create') }}">Add Book</a>
            @endif
        @endauth
    </div>

    <form method="GET" action="{{ route('books.index') }}" class="card card-body mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="search">Search</label>
                <input class="form-control" id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Title, author, ISBN or publisher">
            </div>
            <div class="col-md-3">
                <label class="form-label" id="categoryLabel">Category</label>
                <div class="dropdown catalog-filter-dropdown" data-catalog-dropdown>
                    <input type="hidden" name="category" value="{{ $selectedCategory->id ?? '' }}">
                    <button class="btn btn-dropdown form-control dropdown-toggle w-100" id="categoryDropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-labelledby="categoryLabel categoryDropdownLabel">
                        <span id="categoryDropdownLabel" data-catalog-dropdown-label>{{ $selectedCategory->name ?? 'All categories' }}</span>
                    </button>
                    <ul class="dropdown-menu catalog-filter-menu" aria-labelledby="categoryDropdown" role="menu">
                        <li>
                            <button class="dropdown-item {{ $selectedCategory ? '' : 'active' }}" type="button" role="menuitemradio" aria-checked="{{ $selectedCategory ? 'false' : 'true' }}" data-catalog-dropdown-option data-value="" data-label="All categories">All categories</button>
                        </li>
                    @foreach($categories as $category)
                        @php($isSelectedCategory = $selectedCategory && (string) $selectedCategory->id === (string) $category->id)
                        <li>
                            <button class="dropdown-item {{ $isSelectedCategory ? 'active' : '' }}" type="button" role="menuitemradio" aria-checked="{{ $isSelectedCategory ? 'true' : 'false' }}" data-catalog-dropdown-option data-value="{{ $category->id }}" data-label="{{ $category->name }}">{{ $category->name }}</button>
                        </li>
                    @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label" id="sortLabel">Sort</label>
                <div class="dropdown catalog-filter-dropdown" data-catalog-dropdown>
                    <input type="hidden" name="sort" value="{{ $selectedSort['value'] }}">
                    <button class="btn btn-dropdown form-control dropdown-toggle w-100" id="sortDropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-labelledby="sortLabel sortDropdownLabel">
                        <span id="sortDropdownLabel" data-catalog-dropdown-label>{{ $selectedSort['label'] }}</span>
                    </button>
                    <ul class="dropdown-menu catalog-filter-menu" aria-labelledby="sortDropdown" role="menu">
                        @foreach($sortOptions as $option)
                            @php($isSelectedSort = $selectedSort['value'] === $option['value'])
                            <li>
                                <button class="dropdown-item {{ $isSelectedSort ? 'active' : '' }}" type="button" role="menuitemradio" aria-checked="{{ $isSelectedSort ? 'true' : 'false' }}" data-catalog-dropdown-option data-value="{{ $option['value'] }}" data-label="{{ $option['label'] }}">{{ $option['label'] }}</button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary-action w-100" type="submit">Apply</button>
            </div>
        </div>
        @if(request()->filled('search') || request()->filled('category') || request()->filled('sort'))
            <a class="btn btn-safe mt-2" href="{{ route('books.index') }}">Clear filters</a>
        @endif
    </form>

    <div class="d-flex justify-content-end gap-2 mb-3">
        <button class="btn btn-safe btn-sm active" type="button" data-catalog-view="grid">Grid</button>
        <button class="btn btn-safe btn-sm" type="button" data-catalog-view="list">List</button>
    </div>

    <div class="row g-3" id="catalogResults">
        @forelse($books as $book)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <article class="card h-100 shadow-sm">
                    @include('partials.book-cover', ['book' => $book])
                    <div class="card-body d-flex flex-column">
                        <h2 class="h6"><a class="text-dark text-decoration-none" href="{{ route('books.show', $book) }}">{{ $book->title }}</a></h2>
                        <p class="small text-secondary mb-2">{{ $book->author }} ({{ $book->year_label }})</p>
                        @if($book->read_url)
                            <span class="badge badge-success align-self-start mb-2">Free to read</span>
                        @endif
                        @php($status = $book->availabilityStatus())
                        @if($status === 'Available')
                            <span class="badge badge-available align-self-start mb-2">Available · {{ $book->availableCopiesCount() }} left</span>
                        @elseif($status === 'Reserved')
                            <span class="badge badge-reserved align-self-start mb-2">Reserved</span>
                        @elseif($status === 'Borrowed')
                            <span class="badge badge-borrowed align-self-start mb-2">Borrowed</span>
                        @else
                            <span class="badge badge-neutral align-self-start mb-2">Unavailable</span>
                        @endif
                        @if($status === 'Borrowed')
                            @if($book->expectedReturnDate())
                                <p class="small text-secondary mb-2">Expected return: {{ $book->expectedReturnDate() }}</p>
                            @endif
                        @endif
                        <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
                            <a class="btn btn-safe btn-sm" href="{{ route('books.show', $book) }}">Details</a>
                            @auth
                                @if(auth()->user()->isAdmin())
                                    <div class="dropdown">
                                        <button class="btn btn-dropdown btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">Actions</button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('books.edit', $book) }}">Edit</a></li>
                                            <li>
                                                <form class="confirm-delete" method="POST" action="{{ route('books.archive', $book) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="dropdown-item text-danger" type="submit">Archive</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form class="confirm-delete" method="POST" action="{{ route('books.destroy', $book) }}">
                                                    @csrf @method('DELETE')
                                                    <button class="dropdown-item text-danger" type="submit">Delete</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                    @if($book->availableCopiesCount() > 0)
                                        <form class="confirm-action" method="POST" action="{{ route('loans.borrow', $book) }}">
                                            @csrf
                                            <button class="btn btn-positive btn-sm" type="submit">Borrow</button>
                                        </form>
                                    @else
                                        <form class="confirm-action" method="POST" action="{{ route('reservations.store', $book) }}">
                                            @csrf
                                            <button class="btn btn-wait btn-sm" type="submit">Reserve</button>
                                        </form>
                                    @endif
                                @endif
                            @endauth
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-warning">No books match your search.</div></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $books->links('pagination::bootstrap-5') }}</div>

    <script>
        document.querySelectorAll('[data-catalog-dropdown]').forEach((dropdown) => {
            const input = dropdown.querySelector('input[type="hidden"]');
            const label = dropdown.querySelector('[data-catalog-dropdown-label]');
            const options = dropdown.querySelectorAll('[data-catalog-dropdown-option]');

            options.forEach((option) => {
                option.addEventListener('click', () => {
                    input.value = option.dataset.value;
                    label.textContent = option.dataset.label;

                    options.forEach((item) => {
                        const selected = item === option;
                        item.classList.toggle('active', selected);
                        item.setAttribute('aria-checked', String(selected));
                    });
                });
            });
        });
    </script>
@endsection
