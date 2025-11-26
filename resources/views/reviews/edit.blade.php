@extends('layouts.app')

@section('title', 'Edit Review')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('reviews.index') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">← Back to Reviews</a>
    </div>

    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Edit Review</h3>

            <form id="editReviewForm" class="space-y-6">
                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700">Review Content *</label>
                    <textarea id="content" name="content" rows="6" required
                              class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                              placeholder="Write your review here..."></textarea>
                </div>

                <div>
                    <label for="rating" class="block text-sm font-medium text-gray-700">Rating (Optional)</label>
                    <select id="rating" name="rating"
                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="">No rating</option>
                        <option value="1">1 Star</option>
                        <option value="2">2 Stars</option>
                        <option value="3">3 Stars</option>
                        <option value="4">4 Stars</option>
                        <option value="5">5 Stars</option>
                    </select>
                </div>

                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded"></div>

                <div class="flex justify-end space-x-3">
                    <a href="{{ route('reviews.index') }}" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white py-2 px-4 rounded-md text-sm font-medium">
                        Update Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
requireAuth();

const reviewId = window.location.pathname.split('/').pop();

async function loadReview() {
    try {
        const response = await apiRequest(`/reviews/${reviewId}`);
        if (!response) return;

        const review = await response.json();

        document.getElementById('content').value = review.content || '';
        document.getElementById('rating').value = review.rating || '';
    } catch (error) {
        console.error('Error loading review:', error);
        document.getElementById('errorMessage').textContent = 'Failed to load review';
        document.getElementById('errorMessage').classList.remove('hidden');
    }
}

document.getElementById('editReviewForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const content = document.getElementById('content').value;
    const rating = document.getElementById('rating').value;
    const errorDiv = document.getElementById('errorMessage');

    errorDiv.classList.add('hidden');

    try {
        const response = await apiRequest(`/reviews/${reviewId}`, {
            method: 'PUT',
            body: JSON.stringify({
                content,
                rating: rating ? parseInt(rating) : null
            })
        });

        if (!response) return;

        const data = await response.json();

        if (response.ok) {
            window.location.href = `/reviews/${reviewId}`;
        } else {
            const errorMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Failed to update review');
            errorDiv.textContent = errorMsg;
            errorDiv.classList.remove('hidden');
        }
    } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
    }
});

loadReview();
</script>
@endsection

