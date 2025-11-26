@extends('layouts.app')

@section('title', 'Review Details')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('reviews.index') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">← Back to Reviews</a>
    </div>

    <div id="reviewContent" class="space-y-6">
        <div class="flex items-center justify-center py-12">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
        </div>
    </div>
</div>

@section('scripts')
<script>
const reviewId = window.location.pathname.split('/').pop();

async function loadReview() {
    requireAuth();

    try {
        const response = await apiRequest(`/reviews/${reviewId}`);
        if (!response) return;

        const review = await response.json();

        const reviewContent = document.getElementById('reviewContent');
        const reviewableName = review.reviewable
            ? (review.reviewable.name || `ID: ${review.reviewable.id}`)
            : 'Unknown';
        const reviewableType = review.reviewable_type === 'App\\Models\\Project' ? 'Project' : 'User';
        const reviewableLink = reviewableType === 'Project'
            ? `/projects/${review.reviewable_id}`
            : `#`;

        reviewContent.innerHTML = `
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="flex items-center space-x-2 mb-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                    reviewableType === 'Project' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'
                                }">
                                    ${reviewableType}
                                </span>
                                <a href="${reviewableLink}" class="text-lg font-medium text-gray-900 hover:text-indigo-600">
                                    ${reviewableName}
                                </a>
                            </div>
                            ${review.reviewer_name
                                ? `<p class="text-sm text-gray-600">By: ${review.reviewer_name}</p>`
                                : '<p class="text-sm text-gray-500">By: Anonymous</p>'
                            }
                        </div>
                        <div id="reviewActions" class="flex space-x-2"></div>
                    </div>

                    <div class="mt-4">
                        <p class="text-gray-700 whitespace-pre-wrap">${review.content}</p>
                        ${review.rating
                            ? `<p class="text-lg text-yellow-600 mt-2">${'★'.repeat(review.rating)}</p>`
                            : ''
                        }
                        <p class="text-xs text-gray-400 mt-4">Created: ${new Date(review.created_at).toLocaleString()}</p>
                        ${review.updated_at !== review.created_at
                            ? `<p class="text-xs text-gray-400">Updated: ${new Date(review.updated_at).toLocaleString()}</p>`
                            : ''
                        }
                    </div>
                </div>
            </div>
        `;

        // Check if user can edit/delete
        const userStr = localStorage.getItem('user');
        if (userStr) {
            const user = JSON.parse(userStr);
            // User can edit if they're the reviewer, or delete if reviewer or executive
            if (review.reviewer_id === user.id || user.role === 'executive') {
                const actionsDiv = document.getElementById('reviewActions');
                if (review.reviewer_id === user.id) {
                    actionsDiv.innerHTML = `
                        <a href="/reviews/${review.id}/edit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                            Edit
                        </a>
                    `;
                }
                actionsDiv.innerHTML += `
                    <button onclick="deleteReview(${review.id})" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Delete
                    </button>
                `;
            }
        }
    } catch (error) {
        console.error('Error loading review:', error);
        document.getElementById('reviewContent').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
                Failed to load review. Please try again.
            </div>
        `;
    }
}

async function deleteReview(id) {
    if (!confirm('Are you sure you want to delete this review?')) return;

    try {
        const response = await apiRequest(`/reviews/${id}`, { method: 'DELETE' });
        if (response && response.ok) {
            window.location.href = '/reviews';
        }
    } catch (error) {
        alert('Failed to delete review');
    }
}

loadReview();
</script>
@endsection

