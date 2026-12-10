<html lang="en" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Library System')</title>
    <link rel="stylesheet" href="{{ asset('css/pico.min.css') }}">
</head>

<body>
    <nav class="container">
        <ul>
            <li><strong>Library System</strong></li>
        </ul>
        <ul>
            <li><a href="{{ route('books.index') }}">Books</a></li>
        </ul>
        @auth
            <span>Signed in as {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Sign out</button>
            </form>
        @else
            <a href="{{ route('login') }}">Sign in</a>
            <a href="{{ route('register') }}">Register</a>
        @endauth

    </nav>
    <main class="container">
        @if (session('success'))
            <article role="alert" class="alert-success">{{ session('success') }}</article>
        @endif
        @yield('content')
    </main>

</body>

</html>
