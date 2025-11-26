@extends('layouts.app')

@section('title', 'Project Details')

@section('content')
<div class="mb-4">
    <a href="{{ route('projects.index') }}" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Back to Projects
    </a>
</div>

<div id="projectContent">
    <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>

@section('scripts')
<script>
const projectId = window.location.pathname.split('/').pop();

async function loadProject() {
    requireAuth();

    try {
        const response = await apiRequest(`/projects/${projectId}`);
        if (!response) return;

        const project = await response.json();

        const projectContent = document.getElementById('projectContent');
        projectContent.innerHTML = `
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h1 class="h3 mb-2">${project.name}</h1>
                        </div>
                        <div id="projectActions"></div>
                    </div>
                    <p class="text-muted mb-4">${project.description || 'No description provided'}</p>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h5 class="mb-3">Teams</h5>
                            <div id="teamsList">
                                ${project.teams && project.teams.length > 0
                                    ? project.teams.map(team => `
                                        <div class="bg-light rounded p-3 mb-2">
                                            <p class="mb-1 fw-semibold">${team.name}</p>
                                            ${team.description ? `<p class="text-muted small mb-0">${team.description}</p>` : ''}
                                        </div>
                                    `).join('')
                                    : '<p class="text-muted small">No teams assigned</p>'
                                }
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h5 class="mb-3">Internal Advisors</h5>
                            <div id="advisorsList">
                                ${project.internal_advisors && project.internal_advisors.length > 0
                                    ? project.internal_advisors.map(advisor => `
                                        <div class="bg-light rounded p-3 mb-2">
                                            <p class="mb-1 fw-semibold">${advisor.name}</p>
                                            <p class="text-muted small mb-0">${advisor.email}</p>
                                        </div>
                                    `).join('')
                                    : '<p class="text-muted small">No advisors assigned</p>'
                                }
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">Reviews</h5>
                        <a href="/reviews/create?project_id=${project.id}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> Add Review
                        </a>
                    </div>
                    <div id="projectReviews">
                        <div class="text-center py-4">
                            <div class="spinner-border spinner-border-sm text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Check if user is executive for edit/delete buttons
        const userStr = localStorage.getItem('user');
        if (userStr) {
            const user = JSON.parse(userStr);
            if (user.role === 'executive') {
                const actionsDiv = document.getElementById('projectActions');
                actionsDiv.innerHTML = `
                    <div class="btn-group" role="group">
                        <a href="/projects/${project.id}/edit" class="btn btn-secondary btn-sm">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <button onclick="deleteProject(${project.id})" class="btn btn-danger btn-sm">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </div>
                `;
            }
        }

        // Load reviews
        loadProjectReviews();
    } catch (error) {
        console.error('Error loading project:', error);
        document.getElementById('projectContent').innerHTML = `
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle"></i> Failed to load project. Please try again.
            </div>
        `;
    }
}

async function loadProjectReviews() {
    try {
        const response = await apiRequest('/reviews');
        if (!response) return;

        const reviews = await response.json();
        const projectReviews = reviews.filter(r =>
            r.reviewable_type === 'App\\Models\\Project' && r.reviewable_id == projectId
        );

        const reviewsDiv = document.getElementById('projectReviews');
        if (projectReviews.length === 0) {
            reviewsDiv.innerHTML = '<p class="text-muted">No reviews yet</p>';
            return;
        }

        reviewsDiv.innerHTML = projectReviews.map(review => `
            <div class="border-start border-primary border-3 ps-3 py-2 mb-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        ${review.reviewer_name
                            ? `<p class="mb-1 fw-semibold">${review.reviewer_name}</p>`
                            : '<p class="mb-1 text-muted small">Anonymous</p>'
                        }
                        <p class="mb-2">${review.content}</p>
                        ${review.rating
                            ? `<p class="text-warning mb-2">${'★'.repeat(review.rating)}</p>`
                            : ''
                        }
                        <small class="text-muted">${new Date(review.created_at).toLocaleDateString()}</small>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading reviews:', error);
        document.getElementById('projectReviews').innerHTML = `
            <div class="alert alert-warning" role="alert">
                Failed to load reviews.
            </div>
        `;
    }
}

async function deleteProject(id) {
    if (!confirm('Are you sure you want to delete this project?')) return;

    try {
        const response = await apiRequest(`/projects/${id}`, { method: 'DELETE' });
        if (response && response.ok) {
            window.location.href = '/projects';
        }
    } catch (error) {
        alert('Failed to delete project');
    }
}

loadProject();
</script>
@endsection
