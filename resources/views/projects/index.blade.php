@extends('layouts.app')

@section('title', 'Projects')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Projects</h1>
        <div id="createProjectBtn" class="hidden">
            <a href="{{ route('projects.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                Create Project
            </a>
        </div>
    </div>

    <div id="projectsList" class="space-y-4">
        <div class="flex items-center justify-center py-12">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
        </div>
    </div>
</div>

@section('scripts')
<script>
async function loadProjects() {
    requireAuth();

    try {
        const response = await apiRequest('/projects');
        if (!response) return;

        const projects = await response.json();
        const projectsList = document.getElementById('projectsList');

        // Check if user is executive
        const userStr = localStorage.getItem('user');
        if (userStr) {
            const user = JSON.parse(userStr);
            if (user.role === 'executive') {
                document.getElementById('createProjectBtn').classList.remove('hidden');
            }
        }

        if (projects.length === 0) {
            projectsList.innerHTML = `
                <div class="bg-white shadow rounded-lg p-6 text-center">
                    <p class="text-gray-500">No projects found.</p>
                </div>
            `;
            return;
        }

        projectsList.innerHTML = projects.map(project => `
            <div class="bg-white shadow rounded-lg overflow-hidden hover:shadow-md transition-shadow">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <h3 class="text-lg font-medium text-gray-900">
                                <a href="/projects/${project.id}" class="hover:text-indigo-600">
                                    ${project.name}
                                </a>
                            </h3>
                            <p class="mt-2 text-sm text-gray-500">${project.description || 'No description'}</p>
                            <div class="mt-4 flex items-center space-x-4 text-sm text-gray-500">
                                <span>${project.teams ? project.teams.length : 0} team(s)</span>
                                <span>${project.internal_advisors ? project.internal_advisors.length : 0} advisor(s)</span>
                            </div>
                        </div>
                        <div class="ml-4">
                            <a href="/projects/${project.id}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                                View →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading projects:', error);
        document.getElementById('projectsList').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
                Failed to load projects. Please try again.
            </div>
        `;
    }
}

loadProjects();
</script>
@endsection

