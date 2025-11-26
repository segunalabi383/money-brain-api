@extends('layouts.app')

@section('title', 'Sign Up')

@section('content')
<div class="d-flex align-items-center justify-content-center h-100">
    <div class="w-100" style="max-width: 500px;">
        <div class="card shadow-sm">
            <div class="card-body p-5">
                <h2 class="card-title text-center mb-4">Create your account</h2>

                <form id="registerForm">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required placeholder="John Doe">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" required autocomplete="email" placeholder="email@example.com">
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required autocomplete="new-password" placeholder="Password (min 8 characters)">
                        <small class="form-text text-muted">Must be at least 8 characters long</small>
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm your password">
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select class="form-select" id="role" name="role">
                            <option value="associate">Associate</option>
                            <option value="manager">Manager</option>
                            <option value="executive">Executive</option>
                        </select>
                    </div>

                    <div id="errorMessage" class="alert alert-danger d-none" role="alert"></div>
                    <div id="successMessage" class="alert alert-success d-none" role="alert"></div>

                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        Sign up
                    </button>
                </form>

                <div class="text-center">
                    <p class="mb-0">Already have an account? <a href="{{ route('login') }}" class="text-primary">Sign in</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
// Redirect if already logged in
if (localStorage.getItem('auth_token')) {
    window.location.href = '/dashboard';
}

document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const name = document.getElementById('name').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const password_confirmation = document.getElementById('password_confirmation').value;
    const role = document.getElementById('role').value;
    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');

    errorDiv.classList.add('d-none');
    successDiv.classList.add('d-none');

    // Validate passwords match
    if (password !== password_confirmation) {
        errorDiv.textContent = 'Passwords do not match';
        errorDiv.classList.remove('d-none');
        return;
    }

    // Disable submit button
    const submitBtn = e.target.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating account...';

    try {
        const response = await fetch('/api/register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ name, email, password, password_confirmation, role })
        });

        const data = await response.json();

        if (response.ok) {
            // Store token and user
            localStorage.setItem('auth_token', data.token);
            localStorage.setItem('user', JSON.stringify(data.user));

            // Show success message
            successDiv.textContent = 'Account created successfully! Redirecting...';
            successDiv.classList.remove('d-none');

            // Redirect after a short delay
            setTimeout(() => {
                window.location.href = '/dashboard';
            }, 1000);
        } else {
            // Show error
            const errorMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Registration failed');
            errorDiv.textContent = errorMsg;
            errorDiv.classList.remove('d-none');
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Sign up';
        }
    } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('d-none');
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Sign up';
    }
});
</script>
@endsection

