<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in &middot; EventLedger</title>
    <script>document.documentElement.dataset.theme = localStorage.getItem('theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="auth">
    <div class="card">
        <div class="brand">
            <span class="brand-mark">EL</span>
            <span>EventLedger<small>Operations and finance for event decor</small></span>
        </div>

        <x-flash/>

        <form method="POST" action="/login" class="stack">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <label class="check small"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>

        @if (app()->environment('local'))
            <div class="demo-accounts">
                Demo accounts, password <code>password</code>. Each role sees a different app.
                <ul>
                    @foreach (['owner' => 'Owner, sees everything', 'coordinator' => 'Coordinator, no finance', 'florist' => 'Florist team', 'installer' => 'Installation team'] as $who => $what)
                        <li><button type="button" data-login="{{ $who }}@example.test">{{ $who }}@example.test</button> <span>{{ $what }}</span></li>
                    @endforeach
                </ul>
            </div>
            <script>
                document.querySelectorAll('[data-login]').forEach((b) => b.addEventListener('click', () => {
                    document.getElementById('email').value = b.dataset.login;
                    document.getElementById('password').value = 'password';
                }));
            </script>
        @endif
    </div>
</div>
</body>
</html>
