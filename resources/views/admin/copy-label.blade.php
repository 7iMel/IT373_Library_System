<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Library System Copy Label</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @include('partials.button-styles')
        body { margin:0; font-family:Arial,sans-serif; }
        .label { width:320px; border:2px solid #111; padding:16px; margin:20px; text-align:center; box-sizing:border-box; }
        .title { font-weight:bold; margin:8px 0; }
        .barcode { font-family:monospace; font-size:18px; margin-top:8px; }
        @media print {
            .label { margin:0; break-inside:avoid; }
            .no-print { display:none; }
        }
    </style>
</head>
<body>
    <button class="btn btn-safe no-print" type="button" onclick="window.print()">Print Label</button>
    <div class="label">
        <div>Library System</div>
        <div class="title">{{ $copy->book->title }}</div>
        <img src="{{ route('admin.copies.qr', $copy) }}" alt="QR code" width="180" height="180">
        <div class="barcode">{{ $copy->barcode }}</div>
    </div>
</body>
</html>
