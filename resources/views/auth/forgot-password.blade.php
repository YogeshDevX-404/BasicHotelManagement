@extends('layouts.guest')
@section('title', 'Forgot Password')
@section('content')
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h1 class="h5 fw-bold mb-2">Reset Password</h1>
        <p class="text-muted small mb-4">Enter your registered staff email to generate a reset token.</p>
        @if (session('status'))
            <div class="alert alert-info small">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger small">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email Address</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 mb-3">Send Reset Link</button>
            <a href="{{ route('login') }}" class="d-block text-center small text-decoration-none">Back to login</a>
        </form>
    </div>
</div>
@endsection
