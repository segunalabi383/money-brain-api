@extends('layouts.app')

@section('title', 'Edit Project')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('projects.index') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">← Back to Projects</a>
    </div>

    <div class="bg-white shadow rounded-lg">
        <div class="px-4 py-5 sm:p-6">
            <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Edit Project</h3>

            <form id="editProjectForm" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Project Name *</label>
                    <input type="text" id="name" name="name" required
                           class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea id="description" name="description" rows="4"
                              class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
                </div>

                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded"></div>

                <div class="flex justify-end space-x-3">
                    <a href="{{ route('projects.index') }}" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white py-2 px-4 rounded-md text-sm font-medium">
                        Update Project
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
requireAuth();

const projectId = window.location.pathname.split('/')[2];

async function loadProject() {
    try {
        const response = await apiRequest(`/projects/${projectId}`);
        if (!response) return;

        const project = await response.json();

        document.getElementById('name').value = project.name || '';
        document.getElementById('description').value = project.description || '';
    } catch (error) {
        console.error('Error loading project:', error);
        document.getElementById('errorMessage').textContent = 'Failed to load project';
        document.getElementById('errorMessage').classList.remove('hidden');
    }
}

document.getElementById('editProjectForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const name = document.getElementById('name').value;
    const description = document.getElementById('description').value;
    const errorDiv = document.getElementById('errorMessage');

    errorDiv.classList.add('hidden');

    try {
        const response = await apiRequest(`/projects/${projectId}`, {
            method: 'PUT',
            body: JSON.stringify({ name, description })
        });

        if (!response) return;

        const data = await response.json();

        if (response.ok) {
            window.location.href = `/projects/${projectId}`;
        } else {
            const errorMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Failed to update project');
            errorDiv.textContent = errorMsg;
            errorDiv.classList.remove('hidden');
        }
    } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
    }
});

loadProject();
</script>
@endsection

