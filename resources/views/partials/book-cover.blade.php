<div class="book-cover-frame rounded shadow-sm overflow-hidden {{ $frameClass ?? '' }}" @if(!empty($frameStyle)) style="{{ $frameStyle }}" @endif>
    @if($book->cover)
        <img class="book-cover-image" src="{{ asset('storage/'.$book->cover) }}" alt="Cover of {{ $book->title }}" loading="lazy">
    @else
        <div class="book-cover-placeholder" role="img" aria-label="Cover of {{ $book->title }}">
            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($book->title, 0, 2)) }}
        </div>
    @endif
</div>
