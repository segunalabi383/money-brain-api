<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Reviews",
 *     description="Review management endpoints"
 * )
 */
class ReviewController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/reviews",
     *     tags={"Reviews"},
     *     summary="List reviews",
     *     description="Get a list of reviews. Visibility depends on user role and permissions. Only executives can see reviewer names.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="List of reviews",
     *         @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Review"))
     *     )
     * )
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $reviews = collect();

        if ($user->isExecutive()) {
            // Executives see all reviews with reviewer names
            $reviews = Review::with(['reviewer', 'reviewable'])->get();
        } elseif ($user->isManager()) {
            // Managers see reviews of themselves, their team members, and their projects
            $reviews = $this->getManagerReviews($user);
        } elseif ($user->isAssociate()) {
            // Associates see reviews of their team's projects and themselves
            $reviews = $this->getAssociateReviews($user);
        }

        // Check if user is an internal advisor
        $advisoryProjectIds = $user->advisoryProjects()->pluck('projects.id');
        if ($advisoryProjectIds->isNotEmpty()) {
            $advisoryReviews = Review::where('reviewable_type', Project::class)
                ->whereIn('reviewable_id', $advisoryProjectIds)
                ->with('reviewable')
                ->get();
            $reviews = $reviews->merge($advisoryReviews)->unique('id');
        }

        // Hide reviewer name for non-executives
        $reviews = $reviews->map(function ($review) use ($user) {
            if (!$user->isExecutive()) {
                $review->makeHidden(['reviewer']);
                $review->reviewer_name = null;
            } else {
                $review->reviewer_name = $review->reviewer->name ?? null;
            }
            return $review;
        });

        return response()->json($reviews->values());
    }

    /**
     * @OA\Post(
     *     path="/api/reviews",
     *     tags={"Reviews"},
     *     summary="Create a review",
     *     description="Create a new review for a project or user",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reviewable_type","reviewable_id","content"},
     *             @OA\Property(property="reviewable_type", type="string", enum={"App\\Models\\Project","App\\Models\\User"}, example="App\\Models\\Project"),
     *             @OA\Property(property="reviewable_id", type="integer", example=1),
     *             @OA\Property(property="content", type="string", example="Great project! The team collaboration is excellent."),
     *             @OA\Property(property="rating", type="integer", minimum=1, maximum=5, example=5)
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Review created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - No permission to review this"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'reviewable_type' => 'required|in:App\Models\Project,App\Models\User',
            'reviewable_id' => 'required|integer',
            'content' => 'required|string',
            'rating' => 'nullable|integer|min:1|max:5',
        ]);

        // Verify the reviewable exists
        $reviewable = $validated['reviewable_type']::findOrFail($validated['reviewable_id']);

        // Check if user has permission to review
        if (!$this->canReview($user, $reviewable)) {
            return response()->json(['message' => 'You do not have permission to review this'], 403);
        }

        $review = Review::create([
            'reviewer_id' => $user->id,
            'reviewable_type' => $validated['reviewable_type'],
            'reviewable_id' => $validated['reviewable_id'],
            'content' => $validated['content'],
            'rating' => $validated['rating'] ?? null,
        ]);

        $review->load(['reviewable']);

        // Hide reviewer name for non-executives
        if (!$request->user()->isExecutive()) {
            $review->makeHidden(['reviewer']);
        }

        return response()->json($review, 201);
    }

    /**
     * @OA\Get(
     *     path="/api/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Get review details",
     *     description="Get details of a specific review. User must have permission to view it.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Review ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review details",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - No access to this review"),
     *     @OA\Response(response=404, description="Review not found")
     * )
     */
    public function show(Request $request, Review $review)
    {
        $user = $request->user();

        // Check if user can view this review
        if (!$this->canViewReview($user, $review)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $review->load(['reviewable']);

        // Hide reviewer name for non-executives
        if (!$user->isExecutive()) {
            $review->makeHidden(['reviewer']);
        } else {
            $review->reviewer_name = $review->reviewer->name ?? null;
        }

        return response()->json($review);
    }

    /**
     * @OA\Put(
     *     path="/api/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Update review",
     *     description="Update a review. Only the reviewer can update their own review.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Review ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="content", type="string", example="Updated review content"),
     *             @OA\Property(property="rating", type="integer", minimum=1, maximum=5, example=4)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Review")
     *     ),
     *     @OA\Response(response=403, description="Forbidden - Can only edit your own reviews"),
     *     @OA\Response(response=404, description="Review not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, Review $review)
    {
        $user = $request->user();

        // Only the reviewer can update their review
        if ($review->reviewer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized. You can only edit your own reviews.'], 403);
        }

        $validated = $request->validate([
            'content' => 'sometimes|string',
            'rating' => 'nullable|integer|min:1|max:5',
        ]);

        $review->update($validated);
        $review->load(['reviewable']);

        // Hide reviewer name for non-executives
        if (!$user->isExecutive()) {
            $review->makeHidden(['reviewer']);
        }

        return response()->json($review);
    }

    /**
     * @OA\Delete(
     *     path="/api/reviews/{id}",
     *     tags={"Reviews"},
     *     summary="Delete review",
     *     description="Delete a review. Reviewer can delete their own, executives can delete any.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Review ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Review deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Review deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Review not found")
     * )
     */
    public function destroy(Request $request, Review $review)
    {
        $user = $request->user();

        // Reviewer can delete their own review, executives can delete any
        if ($review->reviewer_id !== $user->id && !$user->isExecutive()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $review->delete();

        return response()->json(['message' => 'Review deleted successfully']);
    }

    /**
     * Check if user can review the given reviewable.
     */
    private function canReview($user, $reviewable): bool
    {
        if ($reviewable instanceof Project) {
            // User can review projects if:
            // 1. Their team is working on it
            // 2. They are an internal advisor
            $teamIds = $user->teams()->pluck('teams.id');
            $isTeamProject = $reviewable->teams()->whereIn('teams.id', $teamIds)->exists();
            $isAdvisor = $reviewable->internalAdvisors()->where('users.id', $user->id)->exists();
            return $isTeamProject || $isAdvisor;
        } elseif ($reviewable instanceof User) {
            // User can review other users if:
            // 1. They are in the same team (as manager or associate)
            // 2. They are reviewing their manager
            $userTeams = $user->teams()->pluck('teams.id');
            $targetUserTeams = $reviewable->teams()->pluck('teams.id');
            $sharedTeams = $userTeams->intersect($targetUserTeams);

            if ($sharedTeams->isNotEmpty()) {
                return true;
            }

            // Check if reviewing manager
            foreach ($userTeams as $teamId) {
                $team = \App\Models\Team::find($teamId);
                $manager = $team->managers()->first();
                if ($manager && $manager->id === $reviewable->id) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    /**
     * Check if user can view the review.
     */
    private function canViewReview($user, $review): bool
    {
        if ($user->isExecutive()) {
            return true;
        }

        $reviewable = $review->reviewable;

        if ($reviewable instanceof Project) {
            // Can view if team is working on it or user is an advisor
            $teamIds = $user->teams()->pluck('teams.id');
            $isTeamProject = $reviewable->teams()->whereIn('teams.id', $teamIds)->exists();
            $isAdvisor = $reviewable->internalAdvisors()->where('users.id', $user->id)->exists();
            return $isTeamProject || $isAdvisor;
        } elseif ($reviewable instanceof User) {
            // Can view if reviewing self, team member, or manager
            if ($reviewable->id === $user->id) {
                return true;
            }

            $userTeams = $user->teams()->pluck('teams.id');
            $targetUserTeams = $reviewable->teams()->pluck('teams.id');
            $sharedTeams = $userTeams->intersect($targetUserTeams);

            return $sharedTeams->isNotEmpty();
        }

        return false;
    }

    /**
     * Get reviews visible to managers.
     */
    private function getManagerReviews($user)
    {
        $reviews = collect();

        // Reviews about the manager
        $reviews = $reviews->merge($user->reviewedBy);

        // Reviews about team members
        $teamIds = $user->teams()->pluck('teams.id');
        $teamMemberIds = DB::table('team_members')
            ->whereIn('team_id', $teamIds)
            ->pluck('user_id')
            ->unique();

        $teamMemberReviews = Review::where('reviewable_type', User::class)
            ->whereIn('reviewable_id', $teamMemberIds)
            ->with('reviewable')
            ->get();

        $reviews = $reviews->merge($teamMemberReviews);

        // Reviews about team projects
        $projectIds = DB::table('project_teams')
            ->whereIn('team_id', $teamIds)
            ->pluck('project_id')
            ->unique();

        $projectReviews = Review::where('reviewable_type', Project::class)
            ->whereIn('reviewable_id', $projectIds)
            ->with('reviewable')
            ->get();

        $reviews = $reviews->merge($projectReviews);

        return $reviews->unique('id');
    }

    /**
     * Get reviews visible to associates.
     */
    private function getAssociateReviews($user)
    {
        $reviews = collect();

        // Reviews about the associate
        $reviews = $reviews->merge($user->reviewedBy);

        // Reviews about team projects
        $teamIds = $user->teams()->pluck('teams.id');
        $projectIds = DB::table('project_teams')
            ->whereIn('team_id', $teamIds)
            ->pluck('project_id')
            ->unique();

        $projectReviews = Review::where('reviewable_type', Project::class)
            ->whereIn('reviewable_id', $projectIds)
            ->with('reviewable')
            ->get();

        $reviews = $reviews->merge($projectReviews);

        return $reviews->unique('id');
    }
}

