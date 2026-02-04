<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SectionController extends Controller
{
    /**
     * Get all sections for an attachment.
     */
    public function index(Attachment $attachment): JsonResponse
    {
        $sections = $attachment->sections()
            ->with(['assignees:id,name,email', 'comments.user:id,name'])
            ->get();

        return response()->json(['sections' => $sections]);
    }

    /**
     * Create a new section from selected text.
     *
     * Called by ONLYOFFICE plugin when user selects text and clicks "Create Section".
     */
    public function store(Request $request, Attachment $attachment): JsonResponse
    {
        $validated = $request->validate([
            'selected_text' => 'required|string|max:10000',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'deadline' => 'nullable|date|after_or_equal:today',
            'assignee_ids' => 'nullable|array',
            'assignee_ids.*' => 'exists:users,id',
        ]);

        // Create section with unique bookmark names
        $section = $attachment->sections()->create([
            'created_by' => Auth::id(),
            'title' => $validated['title'] ?? $this->generateTitle($validated['selected_text']),
            'description' => $validated['description'] ?? null,
            'selected_text' => $validated['selected_text'],
            'bookmark_start' => 'SECTION_START',
            'bookmark_end' => 'SECTION_END',
            'highlight_color' => '#FFFF00',
            'status' => 'pending',
            'deadline' => $validated['deadline'] ?? null,
        ]);

        // Update bookmark names with actual ID
        $section->update([
            'bookmark_start' => "SECTION_{$section->id}_START",
            'bookmark_end' => "SECTION_{$section->id}_END",
        ]);

        // Assign users if provided
        if (! empty($validated['assignee_ids'])) {
            foreach ($validated['assignee_ids'] as $userId) {
                $section->assignments()->create([
                    'user_id' => $userId,
                    'status' => 'pending',
                ]);
            }
        }

        // Load relationships
        $section->load(['assignees:id,name,email']);

        return response()->json([
            'success' => true,
            'section' => [
                'id' => $section->id,
                'title' => $section->title,
                'description' => $section->description,
                'bookmark_start' => $section->bookmark_start,
                'bookmark_end' => $section->bookmark_end,
                'highlight_color' => $section->highlight_color,
                'status' => $section->status,
                'deadline' => $section->deadline?->format('Y-m-d'),
                'assignees' => $section->assignees,
            ],
        ], 201);
    }

    /**
     * Get list of users for assignment.
     */
    public function users(): JsonResponse
    {
        $users = User::query()
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        return response()->json(['users' => $users]);
    }

    /**
     * Add a comment to a section.
     */
    public function addComment(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'content' => 'required|string|max:5000',
        ]);

        $comment = $section->comments()->create([
            'user_id' => Auth::id(),
            'content' => $validated['content'],
        ]);

        $comment->load('user:id,name');

        return response()->json([
            'success' => true,
            'comment' => $comment,
        ], 201);
    }

    /**
     * Get comments for a section.
     */
    public function comments(Section $section): JsonResponse
    {
        $comments = $section->comments()
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['comments' => $comments]);
    }

    /**
     * Mark assignment as viewed/completed.
     */
    public function updateAssignmentStatus(Request $request, Section $section): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:viewed,completed',
        ]);

        $assignment = $section->assignments()
            ->where('user_id', Auth::id())
            ->first();

        if (! $assignment) {
            return response()->json(['error' => 'Assignment not found'], 404);
        }

        if ($validated['status'] === 'viewed') {
            $assignment->markAsViewed();
        } else {
            $assignment->markAsCompleted();
        }

        // Update section status based on all assignments
        $section->updateStatusFromAssignments();

        return response()->json([
            'success' => true,
            'assignment' => $assignment->fresh(),
        ]);
    }

    /**
     * Delete a section.
     */
    public function destroy(Attachment $attachment, Section $section): JsonResponse
    {
        if ($section->attachment_id !== $attachment->id) {
            return response()->json(['error' => 'Section not found'], 404);
        }

        $section->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Generate a title from the selected text (first few words).
     */
    private function generateTitle(string $text): string
    {
        $words = preg_split('/\s+/', trim($text));
        $title = implode(' ', array_slice($words, 0, 5));

        if (count($words) > 5) {
            $title .= '...';
        }

        return $title;
    }
}
