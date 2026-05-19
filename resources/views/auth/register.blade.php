@extends('layouts.app', ['title' => 'Register'])

@section('content')
    <div class="mx-auto mt-12 max-w-md rounded-lg border border-gray-200 bg-white p-8 shadow-sm dark:border-gray-800 dark:bg-[#161615]">
        <h1 class="mb-6 text-2xl font-semibold">Create your account</h1>

        @if ($errors->any())
            <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                    class="w-full rounded-md border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-[#1f1f1d]">
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                    class="w-full rounded-md border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-[#1f1f1d]">
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password</label>
                <input id="password" type="password" name="password" required minlength="8"
                    class="w-full rounded-md border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-[#1f1f1d]">
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                    class="w-full rounded-md border border-gray-300 px-3 py-2 dark:border-gray-700 dark:bg-[#1f1f1d]">
            </div>

            <button type="submit"
                class="w-full rounded-md bg-[#1b1b18] px-4 py-2 text-white hover:bg-black dark:bg-white dark:text-black dark:hover:bg-gray-200">
                Register
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600 dark:text-gray-400">
            Already have an account?
            <a href="{{ route('login') }}" class="underline">Log in</a>
        </p>
    </div>
@endsection
