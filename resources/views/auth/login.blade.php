<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem RPD</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Logo_PPATK_(2014).png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo_PPATK_(2014).png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo_PPATK_(2014).png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center p-4"
    style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 45%, #2563eb 100%);">

    <main class="w-full max-w-100">
        <div class="card p-8">
            <div class="mb-6 flex flex-col items-center text-center">
                <img src="{{ asset('images/Logo_PPATK_(2014).png') }}" alt="Logo PPATK" width="56" height="56"
                    class="mb-4 h-14 w-14 object-contain">
                <h1 class="text-2xl font-bold leading-tight text-ink">Sistem RPD</h1>
                <p class="mt-1 text-sm text-muted">Masukkan Username dan Password</p>
            </div>

            @if ($errors->any())
                <x-alert type="error" class="mb-4">{{ $errors->first() }}</x-alert>
            @endif

            <form method="POST" action="{{ route('login') }}" class="login-form space-y-4">
                @csrf

                <div>
                    <label for="username" class="mb-1.5 block text-sm font-medium text-ink">Username</label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-muted">
                            <x-icon name="user" :size="18" />
                        </span>
                        <input type="text" name="username" id="username" placeholder="Masukkan username" required
                            autocomplete="username" class="input pl-10">
                    </div>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-ink">Password</label>
                    <div class="relative">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-muted">
                            <x-icon name="lock-closed" :size="18" />
                        </span>
                        <input type="password" name="password" id="password" placeholder="Masukkan password" required
                            autocomplete="current-password" class="input pl-10">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-md w-full">
                    Login
                </button>
            </form>

            <footer class="mt-6 text-center text-xs text-muted">
                &copy; {{ date('Y') }} Pusdiklat APU-PPT PPATK
            </footer>
        </div>
    </main>

    <script>
        (function() {
            const form = document.querySelector('form.login-form');
            if (!form) return;

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                // Login selalu mulai dengan sidebar terbuka.
                try {
                    localStorage.removeItem('rpd-sidebar');
                } catch (err) {
                    /* storage blocked */ }
                try {
                    const resp = await fetch('/session/refresh', {
                        credentials: 'same-origin'
                    });
                    if (!resp.ok) throw new Error('refresh-failed');
                    const data = await resp.json();

                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta && data.new_token) meta.setAttribute('content', data.new_token);

                    const tokenInput = form.querySelector('input[name="_token"]');
                    if (tokenInput && data.new_token) tokenInput.value = data.new_token;

                    form.submit();
                } catch (err) {
                    form.submit();
                }
            });
        })();
    </script>
</body>

</html>
