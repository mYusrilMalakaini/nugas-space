@extends('layouts.app')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-100 px-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg p-8">

        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-800">
                Forgot Password?
            </h1>
            <p class="text-gray-500 mt-2">
                Masukkan email yang terdaftar untuk menerima kode OTP.
            </p>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-lg bg-green-100 p-3 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-100 p-3 text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf

            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                Email Address
            </label>

            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('email') }}"
                placeholder="Masukkan email kamu"
                required
                class="w-full rounded-lg border border-gray-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
            >

            <button
                type="submit"
                class="w-full mt-6 rounded-lg bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700 transition"
            >
                Kirim Kode OTP
            </button>
        </form>

        <div class="text-center mt-6">
            <a href="{{ route('login') }}" class="text-blue-600 hover:underline">
                Kembali ke Login
            </a>
        </div>

    </div>
</div>
@endsection
