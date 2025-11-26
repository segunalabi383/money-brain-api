<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Internal Advisors",
 *     description="Internal advisor management endpoints (Executive only)"
 * )
 */
class InternalAdvisorController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/projects/{id}/internal-advisors",
     *     tags={"Internal Advisors"},
     *     summary="Assign internal advisor",
     *     description="Assign a user as an internal advisor to a project (Executive only)",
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
     *             required={"user_id"},
     *             @OA\Property(property="user_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Internal advisor assigned successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Internal advisor assigned successfully")
     *         )
     *     ),
     *     @OA\Response(response=400, description="User is already an internal advisor"),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request, Project $project)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        // Check if user is already an advisor
        if ($project->internalAdvisors()->where('users.id', $validated['user_id'])->exists()) {
            return response()->json(['message' => 'User is already an internal advisor for this project'], 400);
        }

        $project->internalAdvisors()->attach($validated['user_id']);

        return response()->json(['message' => 'Internal advisor assigned successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/projects/{id}/internal-advisors/{user}",
     *     tags={"Internal Advisors"},
     *     summary="Remove internal advisor",
     *     description="Remove a user as an internal advisor from a project (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Project ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="user",
     *         in="path",
     *         required=true,
     *         description="User ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Internal advisor removed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Internal advisor removed successfully")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Project or user not found")
     * )
     */
    public function destroy(Request $request, Project $project, User $user)
    {
        $project->internalAdvisors()->detach($user->id);

        return response()->json(['message' => 'Internal advisor removed successfully']);
    }

    /**
     * @OA\Get(
     *     path="/api/projects/{id}/internal-advisors",
     *     tags={"Internal Advisors"},
     *     summary="List internal advisors",
     *     description="Get a list of internal advisors for a project (Executive only)",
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
     *         description="List of internal advisors",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/User"))
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Project not found")
     * )
     */
    public function index(Project $project)
    {
        $advisors = $project->internalAdvisors;
        return response()->json($advisors);
    }
}

