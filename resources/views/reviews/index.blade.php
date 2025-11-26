@extends('layouts.app')

@section('title', 'Reviews')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Reviews</h1>
        <a href="{{ route('reviews.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
            Create Review
        </a>
    </div>

    <div id="reviewsList" class="space-y-4">
        <div class="flex items-center justify-center py-12">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
        </div>
    </div>
</div>

@section('scripts')
<script>
requireAuth();

async function loadReviews() {
    try {
        const response = await apiRequest('/reviews');
        if (!response) return;

        const reviews = await response.json();
        const reviewsList = document.getElementById('reviewsList');

        if (reviews.length === 0) {
            reviewsList.innerHTML = `
                <div class="bg-white shadow rounded-lg p-6 text-center">
                    <p class="text-gray-500">No reviews found.</p>
                </div>
            `;
            return;
        }

        reviewsList.innerHTML = reviews.map(review => {
            const reviewableName = review.reviewable
                ? (review.reviewable.name || `ID: ${review.reviewable.id}`)
                : 'Unknown';
            const reviewableType = review.reviewable_type === 'App\\Models\\Project' ? 'Project' : 'User';

            return `
                <div class="bg-white shadow rounded-lg overflow-hidden hover:shadow-md transition-shadow">
                    <div class="p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                        reviewableType === 'Project' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'
                                    }">
                                        ${reviewableType}
                                    </span>
                                    <span class="text-sm font-medium text-gray-900">${reviewableName}</span>
                                </div>
                                ${review.reviewer_name
                                    ? `<p class="text-sm text-gray-600 mb-2">By: ${review.reviewer_name}</p>`
                                    : '<p class="text-sm text-gray-500 mb-2">By: Anonymous</p>'
                                }
                                <p class="text-gray-700 mb-2">${review.content}</p>
                                ${review.rating
                                    ? `<p class="text-sm text-yellow-600 mb-2">${'★'.repeat(review.rating)}</p>`
                                    : ''
                                }
                                <p class="text-xs text-gray-400">${new Date(review.created_at).toLocaleDateString()}</p>
                            </div>
                            <div class="ml-4 flex space-x-2">
                                <a href="/reviews/${review.id}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                                    View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    } catch (error) {
        console.error('Error loading reviews:', error);
        document.getElementById('reviewsList').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
                Failed to load reviews. Please try again.
            </div>
        `;
    }
}

loadReviews();
</script>
@endsection

