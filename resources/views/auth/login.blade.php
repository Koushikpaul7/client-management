@extends('layouts.app')

@section('title', 'Log In - eMythMakers Clients Management')

@section('content')
<div class="d-flex align-items-center justify-content-center min-vh-80 py-5">
    <div class="card card-dashboard p-4 p-md-5 shadow-lg border-0 rounded-4" style="max-width: 440px; width: 100%; border-top: 4px solid var(--emm-green-accent) !important;">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center p-3 rounded-4 mb-3 shadow-sm" style="background: #0b132b; color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);">
                <i class="bi bi-layers-half fs-2"></i>
            </div>
            <h4 class="fw-bold tracking-tight mb-1" style="color: var(--emm-navy-deep);">Welcome Back</h4>
            <p class="text-muted small">Enter your administrative credentials to log into eMythMakers Clients Management</p>
        </div>

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" class="form-control border-start-0 py-2.5 ps-0" id="email" name="email" value="{{ old('email') }}" placeholder="admin@emmclients.com" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" class="form-control border-start-0 py-2.5 ps-0" id="password" name="password" placeholder="••••••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-emm-primary w-100 py-2.5 shadow-sm fw-bold">
                <i class="bi bi-box-arrow-in-right me-2"></i> Authenticate Account
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center text-muted extra-small">
            Protected by Session Fingerprinting & Rate Limiting &bull; eMythMakers Management
        </div>
    </div>
</div>
@endsection
