@extends('layouts.app')

@section('title', 'Team Details')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('teams.index') }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium">← Back to Teams</a>
    </div>

    <div id="teamContent" class="space-y-6">
        <div class="flex items-center justify-center py-12">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
        </div>
    </div>
</div>

@section('scripts')
<script>
const teamId = window.location.pathname.split('/').pop();

async function loadTeam() {
    requireAuth();

    try {
        const response = await apiRequest(`/teams/${teamId}`);
        if (!response) return;

        const team = await response.json();

        const teamContent = document.getElementById('teamContent');
        teamContent.innerHTML = `
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h1 class="text-3xl font-bold text-gray-900">${team.name}</h1>
                        <div id="teamActions" class="flex space-x-2"></div>
                    </div>
                    <p class="text-gray-600 mb-6">${team.description || 'No description provided'}</p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-3">Members</h3>
                            <div id="membersList" class="space-y-2">
                                ${team.members && team.members.length > 0
                                    ? team.members.map(member => `
                                        <div class="bg-gray-50 rounded-md p-3">
                                            <p class="text-sm font-medium text-gray-900">${member.name}</p>
                                            <p class="text-xs text-gray-500 mt-1">${member.email}</p>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium mt-1 ${
                                                member.pivot.role === 'manager' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800'
                                            }">
                                                ${member.pivot.role}
                                            </span>
                                        </div>
                                    `).join('')
                                    : '<p class="text-sm text-gray-500">No members</p>'
                                }
                            </div>
                        </div>

                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-3">Projects</h3>
                            <div id="projectsList" class="space-y-2">
                                ${team.projects && team.projects.length > 0
                                    ? team.projects.map(project => `
                                        <div class="bg-gray-50 rounded-md p-3">
                                            <a href="/projects/${project.id}" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">
                                                ${project.name}
                                            </a>
                                            ${project.description ? `<p class="text-xs text-gray-500 mt-1">${project.description}</p>` : ''}
                                        </div>
                                    `).join('')
                                    : '<p class="text-sm text-gray-500">No projects</p>'
                                }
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
                const actionsDiv = document.getElementById('teamActions');
                actionsDiv.innerHTML = `
                    <a href="/teams/${team.id}/edit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Edit
                    </a>
                    <button onclick="deleteTeam(${team.id})" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Delete
                    </button>
                `;
            }
        }
    } catch (error) {
        console.error('Error loading team:', error);
        document.getElementById('teamContent').innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded">
                Failed to load team. Please try again.
            </div>
        `;
    }
}

async function deleteTeam(id) {
    if (!confirm('Are you sure you want to delete this team?')) return;

    try {
        const response = await apiRequest(`/teams/${id}`, { method: 'DELETE' });
        if (response && response.ok) {
            window.location.href = '/teams';
        }
    } catch (error) {
        alert('Failed to delete team');
    }
}

loadTeam();
</script>
@endsection

