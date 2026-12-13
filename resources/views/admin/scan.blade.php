@extends('layouts.app')
@section('title', 'Scan Check-in / Out - Library System')
@section('content')
    <h1 class="h2 mb-3">Scan Check-in / Out</h1>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.scan.process') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="barcode">Copy barcode or QR code</label>
                            <input class="form-control form-control-lg @error('barcode') is-invalid @enderror" id="barcode" name="barcode" value="{{ old('barcode', request('barcode')) }}" placeholder="Scan or enter BC-..." autofocus required>
                            @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="member_email">Member email</label>
                            <input class="form-control @error('member_email') is-invalid @enderror" id="member_email" type="email" name="member_email" value="{{ old('member_email', request('email')) }}" required>
                            @error('member_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-positive" name="action" value="checkout" type="submit">Check Out</button>
                            <button class="btn btn-positive" name="action" value="checkin" type="submit">Check In</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header"><strong>Scanned Copy</strong></div>
                <div class="card-body">
                    @if($copy)
                        <div style="width:120px" class="mb-3">
                            @include('partials.book-cover', ['book' => $copy->book])
                        </div>
                        <h2 class="h5">{{ $copy->book->title }}</h2>
                        <p class="mb-1"><code>{{ $copy->barcode }}</code></p>
                        <span class="badge {{ $copy->status === 'available' ? 'badge-available' : ($copy->status === 'borrowed' ? 'badge-borrowed' : ($copy->status === 'reserved' ? 'badge-reserved' : 'badge-neutral')) }}">{{ ucfirst($copy->status) }}</span>
                        <div class="mt-3">
                            <img src="{{ route('admin.copies.qr', $copy) }}" alt="QR code for {{ $copy->barcode }}" width="160" height="160">
                        </div>
                    @else
                        <p class="text-secondary mb-0">Scan a barcode to preview copy details.</p>
                    @endif
                    @if($member)
                        <hr>
                        <strong>Member:</strong> {{ $member->name }}<br>
                        <span class="text-secondary">{{ $member->email }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
