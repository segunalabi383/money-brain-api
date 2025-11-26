<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Money for Brains')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light d-flex flex-column" style="min-height: 100vh;">
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm border-bottom">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold text-primary" href="{{ route('dashboard') }}">Money for Brains</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('projects.index') }}">Projects</a>
                    </li>
                    <li class="nav-item" id="teamsNavItem" style="display: none;">
                        <a class="nav-link" href="{{ route('teams.index') }}">Teams</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('reviews.index') }}">Reviews</a>
                    </li>
                </ul>
                <ul class="navbar-nav" id="authNav">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm ms-2" href="{{ route('register') }}">Sign Up</a>
                    </li>
                </ul>
                <ul class="navbar-nav" id="userNav" style="display: none;">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('profile') }}" id="userNameLink">Profile</a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-muted" id="userRole"></span>
                    </li>
                    <li class="nav-item">
                        <button class="btn btn-danger btn-sm ms-2" onclick="logout()">Logout</button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 d-flex flex-column">
        <div class="container-fluid py-4 flex-grow-1 d-flex flex-column">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="flex-grow-1">
                @yield('content')
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const API_BASE_URL = '/api';
        function getAuthToken() {
            return localStorage.getItem('auth_token');
        }
        function setAuthToken(token) {
            localStorage.setItem('auth_token', token);
        }
        function removeAuthToken() {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('user');
        }
        async function apiRequest(url, options = {}) {
            const token = getAuthToken();
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...options.headers
            };
            if (token) {
                headers['Authorization'] = `Bearer ${token}`;
            }
            const response = await fetch(`${API_BASE_URL}${url}`, {
                ...options,
                headers
            });
            if (response.status === 401) {
                removeAuthToken();
                window.location.href = '/login';
                return null;
            }
            return response;
        }
        async function logout() {
            try {
                await apiRequest('/logout', { method: 'POST' });
            } catch (error) {
                console.error('Logout error:', error);
            } finally {
                removeAuthToken();
                window.location.href = '/login';
            }
        }
        function isAuthenticated() {
            return !!getAuthToken();
        }
        function requireAuth() {
            if (!isAuthenticated()) {
                window.location.href = '/login';
            }
        }
        function updateNavigation() {
            const token = getAuthToken();
            const userStr = localStorage.getItem('user');
            if (token && userStr) {
                const user = JSON.parse(userStr);
                document.getElementById('authNav').style.display = 'none';
                document.getElementById('userNav').style.display = 'flex';
                document.getElementById('userNameLink').textContent = user.name || 'Profile';
                document.getElementById('userRole').textContent = user.role ? user.role.charAt(0).toUpperCase() + user.role.slice(1) : '';
                if (user.role === 'executive') {
                    document.getElementById('teamsNavItem').style.display = 'block';
                }
            } else {
                document.getElementById('authNav').style.display = 'flex';
                document.getElementById('userNav').style.display = 'none';
                document.getElementById('teamsNavItem').style.display = 'none';
            }
        }
        updateNavigation();
    </script>
    @yield('scripts')
</body>
</html>
