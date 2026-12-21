<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Portal Digital Desa Jambu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto flex min-h-screen max-w-md items-center px-6 py-12">
        <section class="w-full rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <p class="text-sm font-semibold text-green-800">Portal Digital</p>
            <h1 class="mt-1 text-2xl font-bold">Desa Jambu</h1>
            <p class="mt-2 text-sm text-slate-600">
                Masuk ke area administrasi desa.
            </p>

            @if (session('status'))
                <p class="mt-5 rounded-lg bg-green-50 p-3 text-sm text-green-800" role="status">
                    {{ session('status') }}
                </p>
            @endif

            <form
                class="mt-6 space-y-5"
                method="POST"
                action="{{ route('admin.login.store') }}"
            >
                @csrf

                <div>
                    <label class="mb-1 block text-sm font-medium" for="email">
                        Email
                    </label>
                    <input
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium" for="password">
                        Kata sandi
                    </label>
                    <input
                        class="w-full rounded-lg border border-slate-300 px-3 py-2"
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                @error('email')
                    <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror

                @error('password')
                    <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror

                <button
                    type="submit"
                    style="display:block !important; visibility:visible !important; opacity:1 !important; position:relative; z-index:10; width:100%; min-height:48px; padding:12px; border:0; border-radius:8px; background:#166534; color:#ffffff; font-weight:600; cursor:pointer;"
                >
                    Masuk
                </button>
            </form>
        </section>
    </main>
</body>
</html>