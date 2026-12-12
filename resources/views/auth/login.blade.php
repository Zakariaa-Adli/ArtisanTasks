@extends('layouts.guest')

@section('title', 'Log In · ' . config('app.name', 'TaskFlow'))

@section('content')
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white" aria-hidden="true">TF</span>
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Welcome back</h1>
            <p class="text-sm text-slate-500">Log in to continue to TaskFlow.</p>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4">
            <ul class="list-inside list-disc text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                aria-invalid="@error('email') true @else false @enderror" aria-describedby="email-error"
                class="block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-600/20 @error('email') border-red-500 @enderror">
            @error('email')<p id="email-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                aria-invalid="@error('password') true @else false @enderror" aria-describedby="password-error"
                class="block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-600/20 @error('password') border-red-500 @enderror">
            @error('password')<p id="password-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <label for="remember" class="flex items-center gap-2 text-sm text-slate-600">
            <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-600/20">
            Remember me
        </label>

        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Log In</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Don’t have an account yet?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-700 hover:text-indigo-600 focus-visible:outline-2 focus-visible:outline-indigo-600">Create one</a>
    </p>
@endsection
