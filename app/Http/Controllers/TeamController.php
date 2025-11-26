<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Teams",
 *     description="Team management endpoints (Executive only)"
 * )
 */
class TeamController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/teams",
     *     tags={"Teams"},
     *     summary="List all teams",
     *     description="Get a list of all teams with members and projects (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of teams",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Team"))
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required")
     * )
     */
    public function index()
    {
        $teams = Team::with(['members', 'projects'])->get();
        return response()->json($teams);
    }

    /**
     * @OA\Post(
     *     path="/api/teams",
     *     tags={"Teams"},
     *     summary="Create a new team",
     *     description="Create a new team (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Development Team"),
     *             @OA\Property(property="description", type="string", example="Main development team")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Team created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Team")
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
        ]);

        $team = Team::create($validated);

        return response()->json($team, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/teams/{id}",
     *     tags={"Teams"},
     *     summary="Get team details",
     *     description="Get details of a specific team",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Team details",
     *         @OA\JsonContent(ref="#/components/schemas/Team")
     *     ),
     *     @OA\Response(response=404, description="Team not found")
     * )
     */
    public function show(Team $team)
    {
        $team->load(['members', 'projects']);
        return response()->json($team);
    }

    /**
     * @OA\Put(
     *     path="/api/teams/{id}",
     *     tags={"Teams"},
     *     summary="Update team",
     *     description="Update team information (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Development Team"),
     *             @OA\Property(property="description", type="string", example="Main development team")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Team updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Team")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Team not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, Team $team)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
        ]);

        $team->update($validated);

        return response()->json($team);
    }

    /**
     * @OA\Delete(
     *     path="/api/teams/{id}",
     *     tags={"Teams"},
     *     summary="Delete team",
     *     description="Delete a team (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Team deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Team deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Team not found")
     * )
     */
    public function destroy(Team $team)
    {
        $team->delete();
        return response()->json(['message' => 'Team deleted successfully']);
    }

    /**
     * @OA\Post(
     *     path="/api/teams/{id}/assign-user",
     *     tags={"Teams"},
     *     summary="Assign user to team",
     *     description="Assign a user to a team with a role (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","role"},
     *             @OA\Property(property="user_id", type="integer", example=1),
     *             @OA\Property(property="role", type="string", enum={"manager","associate"}, example="associate")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User assigned successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User assigned to team successfully")
     *         )
     *     ),
     *     @OA\Response(response=400, description="User already in team"),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function assignUser(Request $request, Team $team)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:manager,associate',
        ]);

        // Check if user is already in the team
        if ($team->members()->where('user_id', $validated['user_id'])->exists()) {
            return response()->json(['message' => 'User is already a member of this team'], 400);
        }

        $team->members()->attach($validated['user_id'], ['role' => $validated['role']]);

        return response()->json(['message' => 'User assigned to team successfully']);
    }

    /**
     * @OA\Delete(
     *     path="/api/teams/{id}/remove-user/{user}",
     *     tags={"Teams"},
     *     summary="Remove user from team",
     *     description="Remove a user from a team (Executive only)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID",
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
     *         description="User removed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="User removed from team successfully")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Executive access required"),
     *     @OA\Response(response=404, description="Team or user not found")
     * )
     */
    public function removeUser(Request $request, Team $team, User $user)
    {
        $team->members()->detach($user->id);

        return response()->json(['message' => 'User removed from team successfully']);
    }
}

