@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="mb-4">
    <h1 class="h2">Dashboard</h1>
    <p class="text-muted">Welcome back, <span id="userName"></span>!</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="bi bi-folder fs-3 text-primary"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-0">Projects</h6>
                        <h4 class="mb-0" id="projectsCount">-</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="bi bi-people fs-3 text-info"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-0">Teams</h6>
                        <h4 class="mb-0" id="teamsCount">-</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <i class="bi bi-star fs-3 text-warning"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-0">Reviews</h6>
                        <h4 class="mb-0" id="reviewsCount">-</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Recent Projects</h5>
            </div>
            <div class="card-body">
                <div id="recentProjects">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Recent Reviews</h5>
            </div>
            <div class="card-body">
                <div id="recentReviews">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
async function loadDashboard() {
    requireAuth();

    // Load user info
    const userStr = localStorage.getItem('user');
    if (userStr) {
        const user = JSON.parse(userStr);
        document.getElementById('userName').textContent = user.name || 'User';
    }

    try {
        // Load projects
        const projectsResponse = await apiRequest('/projects');
        if (projectsResponse) {
            const projects = await projectsResponse.json();
            document.getElementById('projectsCount').textContent = projects.length || 0;

            // Display recent projects
            const recentProjectsDiv = document.getElementById('recentProjects');
            if (projects.length > 0) {
                recentProjectsDiv.innerHTML = projects.slice(0, 5).map(project => `
                    <div class="border-start border-primary border-3 ps-3 mb-3">
                        <a href="/projects/${project.id}" class="text-decoration-none fw-semibold text-primary">
                            ${project.name}
                        </a>
                        <p class="text-muted small mb-0 mt-1">${project.description || 'No description'}</p>
                    </div>
                `).join('');
            } else {
                recentProjectsDiv.innerHTML = '<p class="text-muted">No projects found</p>';
            }
        }

        // Load teams (if executive)
        const userStr = localStorage.getItem('user');
        if (userStr) {
            const user = JSON.parse(userStr);
            if (user.role === 'executive') {
                const teamsResponse = await apiRequest('/teams');
                if (teamsResponse) {
                    const teams = await teamsResponse.json();
                    document.getElementById('teamsCount').textContent = teams.length || 0;
                }
            } else {
                document.getElementById('teamsCount').textContent = 'N/A';
            }
        }

        // Load reviews
        const reviewsResponse = await apiRequest('/reviews');
        if (reviewsResponse) {
            const reviews = await reviewsResponse.json();
            document.getElementById('reviewsCount').textContent = reviews.length || 0;

            // Display recent reviews
            const recentReviewsDiv = document.getElementById('recentReviews');
            if (reviews.length > 0) {
                recentReviewsDiv.innerHTML = reviews.slice(0, 5).map(review => `
                    <div class="border-start border-success border-3 ps-3 mb-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <span class="badge bg-secondary">${review.reviewable_type === 'App\\Models\\Project' ? 'Project' : 'User'}</span>
                                <p class="mb-1 mt-2">${review.content}</p>
                                ${review.rating ? `<p class="text-warning mb-1">${'★'.repeat(review.rating)}</p>` : ''}
                                <small class="text-muted">${new Date(review.created_at).toLocaleDateString()}</small>
                            </div>
                        </div>
                    </div>
                `).join('');
            } else {
                recentReviewsDiv.innerHTML = '<p class="text-muted">No reviews found</p>';
            }
        }
    } catch (error) {
        console.error('Error loading dashboard:', error);
    }
}

loadDashboard();
</script>
@endsection
