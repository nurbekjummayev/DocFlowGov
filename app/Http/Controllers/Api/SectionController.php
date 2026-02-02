<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    /**
     * Get all sections for an attachment.
     */
    public function index(Attachment $attachment): JsonResponse
    {
        $sections = $attachment->sections()->get([
            'id',
            'title',
            'selected_text',
            'bookmark_start',
            'bookmark_end',
            'highlight_color',
        ]);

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
        ]);

        // Create section with unique bookmark names
        $section = $attachment->sections()->create([
            'title' => $validated['title'] ?? $this->generateTitle($validated['selected_text']),
            'selected_text' => $validated['selected_text'],
            'bookmark_start' => 'SECTION_START',  // Will be updated with ID
            'bookmark_end' => 'SECTION_END',
            'highlight_color' => '#FFFF00',
        ]);

        // Update bookmark names with actual ID
        $section->update([
            'bookmark_start' => "SECTION_{$section->id}_START",
            'bookmark_end' => "SECTION_{$section->id}_END",
        ]);

        return response()->json([
            'success' => true,
            'section' => [
                'id' => $section->id,
                'title' => $section->title,
                'bookmark_start' => $section->bookmark_start,
                'bookmark_end' => $section->bookmark_end,
                'highlight_color' => $section->highlight_color,
            ],
        ], 201);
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
