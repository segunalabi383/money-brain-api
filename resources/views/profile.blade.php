@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Profile Information</h5>
    </div>
    <div class="card-body">
        <div id="profileContent">
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
async function loadProfile() {
    try {
        const response = await apiRequest('/me');
        if (!response) return;

        const user = await response.json();

        const profileContent = document.getElementById('profileContent');
        profileContent.innerHTML = `
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Name</label>
                    <p class="mb-0">${user.name || 'N/A'}</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Email</label>
                    <p class="mb-0">${user.email || 'N/A'}</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Role</label>
                    <div>
                        <span class="badge ${
                            user.role === 'executive' ? 'bg-purple' :
                            user.role === 'manager' ? 'bg-primary' :
                            'bg-success'
                        }">
                            ${user.role ? user.role.charAt(0).toUpperCase() + user.role.slice(1) : 'N/A'}
                        </span>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Member Since</label>
                    <p class="mb-0">${user.created_at ? new Date(user.created_at).toLocaleDateString() : 'N/A'}</p>
                </div>
            </div>
        `;
    } catch (error) {
        console.error('Error loading profile:', error);
        document.getElementById('profileContent').innerHTML = `
            <div class="alert alert-danger" role="alert">
                Failed to load profile. Please try again.
            </div>
        `;
    }
}

// Load profile on page load
requireAuth();
loadProfile();
</script>
@endsection
