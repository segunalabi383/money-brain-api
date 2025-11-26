@extends('layouts.app')

@section('title', 'Teams')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-900">Teams</h1>
        <a href="{{ route('teams.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
            Create Team
        </a>
    </div>

    <div id="teamsList" class="space-y-4">
        <div class="flex items-center justify-center py-12">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
        </div>
    </div>
</div>

@section('scripts')
<script>
requireAuth();

async function loadTeams() {
    try {
        const response = await apiRequest('/teams');
        if (!response) return;

        const teams = await response.json();
        const teamsList = document.getElementById('teamsList');

        if (teams.length === 0) {
            teamsList.innerHTML = `
                <div class="bg-white shadow rounded-lg p-6 text-center">
                    <p class="text-gray-500">No teams found.</p>
                </div>
            `;
            return;
        }

        teamsList.innerHTML = teams.map(team => `
            <div class="bg-white shadow rounded-lg overflow-hidden hover:shadow-md transition-shadow">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <h3 class="text-lg font-medium text-gray-900">
                                <a href="/teams/${team.id}" class="hover:text-indigo-600">
                                    ${team.name}
                                </a>
                            </h3>
                            <p class="mt-2 text-sm text-gray-500">${team.description || 'No description'}</p>
                            <div class="mt-4 flex items-center space-x-4 text-sm text-gray-500">
                                <span>${team.members ? team.members.length : 0} member(s)</span>
                                <span>${team.projects ? team.projects.length : 0} project(s)</span>
                            </div>
                        </div>
                        <div class="ml-4 flex space-x-2">
                            <a href="/teams/${team.id}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                                View →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (error) {
        console.error('Error loading teams:', error);
        document.getElementById('teamsList').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
                Failed to load teams. Please try again.
            </div>
        `;
    }
}

loadTeams();
</script>
@endsection

