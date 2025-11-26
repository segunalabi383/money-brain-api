<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Projects",
 *     description="Project management endpoints"
 * )
 */
class ProjectController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/projects",
     *     tags={"Projects"},
     *     summary="List projects",
     *     description="Get a list of projects. Executives see all projects, others see projects they're involved in.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of projects",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Project"))
     *     )
     * )
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isExecutive()) {
            $projects = Project::with(['teams', 'internalAdvisors'])->get();
        } else {
            // Get projects from user's teams
            $teamIds = $user->teams()->pluck('teams.id');
            $projectIds = DB::table('project_teams')
                ->whereIn('team_id', $teamIds)
                ->pluck('project_id');

            // Get projects where user is an internal advisor
            $advisoryProjectIds = $user->advisoryProjects()->pluck('projects.id');

            // Combine and get unique project IDs
            $allProjectIds = $projectIds->merge($advisoryProjectIds)->unique();

            $projects = Project::whereIn('id', $allProjectIds)
                ->with(['teams', 'internalAdvisors'])
                ->get();
        }

        return response()->json($projects);
    }

    /**
     * @OA\Post(
     *     path="/api/projects",
     *     tags={"Projects"},
     *     summary="Create a new project",
     *     description="Create a new project (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="E-Commerce Platform"),
     *             @OA\Property(property="description", type="string", example="Building a new e-commerce platform"),
     *             @OA\Property(property="team_ids", type="array", @OA\Items(type="integer"), example={1,2})
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Project created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Project")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'team_ids' => 'nullable|array',
            'team_ids.*' => 'exists:teams,id',
        ]);

        $project = Project::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        if (isset($validated['team_ids'])) {
            $project->teams()->attach($validated['team_ids']);
        }

        $project->load(['teams', 'internalAdvisors']);

        return response()->json($project, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/projects/{id}",
     *     tags={"Projects"},
     *     summary="Get project details",
     *     description="Get details of a specific project. User must be involved in the project or be an executive.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Project ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Project details",
     *         @OA\JsonContent(ref="#/components/schemas/Project")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - No access to this project"),
     *     @OA\Response(response=404, description="Project not found")
     * )
     */
    public function show(Request $request, Project $project)
    {
        $user = $request->user();

        // Check access
        if (!$user->isExecutive()) {
            $hasAccess = false;

            // Check if user's team is working on this project
            $teamIds = $user->teams()->pluck('teams.id');
            $hasAccess = $project->teams()->whereIn('teams.id', $teamIds)->exists();

            // Check if user is an internal advisor
            if (!$hasAccess) {
                $hasAccess = $project->internalAdvisors()->where('users.id', $user->id)->exists();
            }

            if (!$hasAccess) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $project->load(['teams', 'internalAdvisors']);
        return response()->json($project);
    }

    /**
     * @OA\Put(
     *     path="/api/projects/{id}",
     *     tags={"Projects"},
     *     summary="Update project",
     *     description="Update project information (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Project ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="E-Commerce Platform"),
     *             @OA\Property(property="description", type="string", example="Building a new e-commerce platform"),
     *             @OA\Property(property="team_ids", type="array", @OA\Items(type="integer"), example={1,2})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Project updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Project")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Project not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'team_ids' => 'sometimes|array',
            'team_ids.*' => 'exists:teams,id',
        ]);

        $project->update([
            'name' => $validated['name'] ?? $project->name,
            'description' => $validated['description'] ?? $project->description,
        ]);

        if (isset($validated['team_ids'])) {
            $project->teams()->sync($validated['team_ids']);
        }

        $project->load(['teams', 'internalAdvisors']);

        return response()->json($project);
    }

    /**
     * @OA\Delete(
     *     path="/api/projects/{id}",
     *     tags={"Projects"},
     *     summary="Delete project",
     *     description="Delete a project (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Project ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Project deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Project deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Project not found")
     * )
     */
    public function destroy(Project $project)
    {
        $project->delete();
        return response()->json(['message' => 'Project deleted successfully']);
    }

    /**
     * @OA\Post(
     *     path="/api/projects/{id}/assign-teams",
     *     tags={"Projects"},
     *     summary="Assign teams to project",
     *     description="Assign teams to a project (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Project ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"team_ids"},
     *             @OA\Property(property="team_ids", type="array", @OA\Items(type="integer"), example={1,2})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Teams assigned successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Project")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Project not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function assignTeams(Request $request, Project $project)
    {
        $validated = $request->validate([
            'team_ids' => 'required|array',
            'team_ids.*' => 'exists:teams,id',
        ]);

        $project->teams()->syncWithoutDetaching($validated['team_ids']);

        $project->load(['teams', 'internalAdvisors']);

        return response()->json($project);
    }
}

