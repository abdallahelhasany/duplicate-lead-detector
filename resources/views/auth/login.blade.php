@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
    <div class="auth-wrap">
        <div class="card">
            <h1>Sign in</h1>
            <p class="muted">Review duplicate leads and merge them with an audit trail.</p>
            <form method="post" action="{{ route('login.store') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>
                <button class="btn" type="submit">Sign in</button>
            </form>
        </div>
    </div>
@endsection
