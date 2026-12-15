@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <section class="login-card">
        <p class="eyebrow">Inventory and Supply Chain</p>
        <h1>Sign in to the desk</h1>
        <p class="lede">Warehouse, logistics, supplier, manager, and administrator accounts use the same door. The desk you see depends on your role.</p>

        <form method="POST" action="{{ route('login.store') }}" class="stack">
            @csrf

            <label>
                Email
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>

            <label>
                Password
                <input type="password" name="password" required autocomplete="current-password">
            </label>

            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Remember this browser
            </label>

            @error('email')
                <p class="form-error">{{ $message }}</p>
            @enderror

            <button type="submit" class="button">Sign in</button>
        </form>
    </section>
@endsection
