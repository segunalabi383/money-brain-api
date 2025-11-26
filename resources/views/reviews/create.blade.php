@extends('layouts.app')

@section('title', 'Create Review')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('reviews.index') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">← Back to Reviews</a>
    </div>

    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Create New Review</h3>

            <form id="createReviewForm" class="space-y-6">
                <div>
                    <label for="reviewable_type" class="block text-sm font-medium text-gray-700">Review Type *</label>
                    <select id="reviewable_type" name="reviewable_type" required
                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="">Select type</option>
                        <option value="App\\Models\\Project">Project</option>
                        <option value="App\\Models\\User">User</option>
                    </select>
                </div>

                <div>
                    <label for="reviewable_id" class="block text-sm font-medium text-gray-700">Select Item *</label>
                    <select id="reviewable_id" name="reviewable_id" required
                            class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="">Select an item</option>
                    </select>
                </div>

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
                        Create Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
requireAuth();

let projects = [];
let users = [];

// Load projects and users on page load
async function loadOptions() {
    try {
        // Load projects
        const projectsResponse = await apiRequest('/projects');
        if (projectsResponse) {
            projects = await projectsResponse.json();
        }

        // Load users (if executive)
        const userStr = localStorage.getItem('user');
        if (userStr) {
            const user = JSON.parse(userStr);
            if (user.role === 'executive') {
                const usersResponse = await apiRequest('/users');
                if (usersResponse) {
                    users = await usersResponse.json();
                }
            }
        }
    } catch (error) {
        console.error('Error loading options:', error);
    }
}

// Update reviewable options when type changes
document.getElementById('reviewable_type').addEventListener('change', function() {
    const type = this.value;
    const select = document.getElementById('reviewable_id');
    select.innerHTML = '<option value="">Select an item</option>';

    if (type === 'App\\Models\\Project') {
        projects.forEach(project => {
            select.innerHTML += `<option value="${project.id}">${project.name}</option>`;
        });
    } else if (type === 'App\\Models\\User') {
        users.forEach(user => {
            select.innerHTML += `<option value="${user.id}">${user.name} (${user.email})</option>`;
        });
    }
});

// Check for project_id in URL params
const urlParams = new URLSearchParams(window.location.search);
const projectId = urlParams.get('project_id');
if (projectId) {
    loadOptions().then(() => {
        document.getElementById('reviewable_type').value = 'App\\Models\\Project';
        document.getElementById('reviewable_type').dispatchEvent(new Event('change'));
        document.getElementById('reviewable_id').value = projectId;
    });
} else {
    loadOptions();
}

document.getElementById('createReviewForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const reviewable_type = document.getElementById('reviewable_type').value;
    const reviewable_id = document.getElementById('reviewable_id').value;
    const content = document.getElementById('content').value;
    const rating = document.getElementById('rating').value;
    const errorDiv = document.getElementById('errorMessage');

    errorDiv.classList.add('hidden');

    try {
        const response = await apiRequest('/reviews', {
            method: 'POST',
            body: JSON.stringify({
                reviewable_type,
                reviewable_id: parseInt(reviewable_id),
                content,
                rating: rating ? parseInt(rating) : null
            })
        });

        if (!response) return;

        const data = await response.json();

        if (response.ok) {
            window.location.href = `/reviews/${data.id}`;
        } else {
            const errorMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Failed to create review');
            errorDiv.textContent = errorMsg;
            errorDiv.classList.remove('hidden');
        }
    } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
    }
});
</script>
@endsection

