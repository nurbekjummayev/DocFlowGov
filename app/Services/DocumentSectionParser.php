<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Section;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class DocumentSectionParser
{
    /**
     * Parse a DOCX file and sync section content with database.
     *
     * @return array<string, mixed>
     */
    public function syncSectionsFromDocument(Attachment $attachment): array
    {
        $filePath = Storage::disk('public')->path($attachment->file_path);

        if (! file_exists($filePath)) {
            return ['success' => false, 'error' => 'File not found'];
        }

        try {
            // Get all sections for this attachment
            $sections = $attachment->sections()->get();

            if ($sections->isEmpty()) {
                return ['success' => true, 'synced' => 0, 'message' => 'No sections to sync'];
            }

            // Parse document and extract bookmarked content
            $bookmarkContents = $this->extractBookmarkContents($filePath);

            $syncedCount = 0;

            foreach ($sections as $section) {
                $bookmarkName = $section->bookmark_start;

                if (isset($bookmarkContents[$bookmarkName])) {
                    $newText = $bookmarkContents[$bookmarkName];

                    // Only update if text has changed
                    if ($section->selected_text !== $newText) {
                        $section->update(['selected_text' => $newText]);
                        $syncedCount++;

                        Log::info('Section text synced', [
                            'section_id' => $section->id,
                            'bookmark' => $bookmarkName,
                        ]);
                    }
                }
            }

            return [
                'success' => true,
                'synced' => $syncedCount,
                'total' => $sections->count(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to sync sections', [
                'attachment_id' => $attachment->id,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Extract text content for each bookmark in the document.
     *
     * @return array<string, string>
     */
    private function extractBookmarkContents(string $filePath): array
    {
        $contents = [];

        // DOCX files are ZIP archives containing XML
        $zip = new ZipArchive;

        if ($zip->open($filePath) !== true) {
            return $contents;
        }

        // Read the main document content
        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! $documentXml) {
            return $contents;
        }

        // Parse XML to find bookmarks and their content
        $contents = $this->parseBookmarksFromXml($documentXml);

        return $contents;
    }

    /**
     * Parse bookmarks from document XML.
     *
     * @return array<string, string>
     */
    private function parseBookmarksFromXml(string $xml): array
    {
        $contents = [];

        // Load XML
        $dom = new \DOMDocument;
        $dom->loadXML($xml);

        $xpath = new \DOMXPath($dom);

        // Register namespaces used in DOCX
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        // Find all bookmark starts
        $bookmarkStarts = $xpath->query('//w:bookmarkStart');

        foreach ($bookmarkStarts as $bookmarkStart) {
            $bookmarkName = $bookmarkStart->getAttribute('w:name');
            $bookmarkId = $bookmarkStart->getAttribute('w:id');

            // Skip internal bookmarks
            if (str_starts_with($bookmarkName, '_')) {
                continue;
            }

            // Only process our section bookmarks
            if (! str_starts_with($bookmarkName, 'SECTION_')) {
                continue;
            }

            // Find the corresponding bookmark end
            $bookmarkEnds = $xpath->query("//w:bookmarkEnd[@w:id='{$bookmarkId}']");

            if ($bookmarkEnds->length === 0) {
                continue;
            }

            // Extract text between bookmark start and end
            $text = $this->extractTextBetweenBookmarks($bookmarkStart, $bookmarkEnds->item(0), $xpath);

            if ($text) {
                $contents[$bookmarkName] = $text;
            }
        }

        return $contents;
    }

    /**
     * Extract text between bookmark start and end elements.
     */
    private function extractTextBetweenBookmarks(\DOMElement $start, \DOMElement $end, \DOMXPath $xpath): string
    {
        $text = '';
        $collecting = false;
        $startNode = $start;
        $endNode = $end;

        // Get common ancestor
        $parent = $start->parentNode;

        while ($parent) {
            // Find all text nodes within the parent
            $textNodes = $xpath->query('.//w:t', $parent);

            $foundStart = false;
            $foundEnd = false;

            foreach ($textNodes as $textNode) {
                // Check if we've reached the bookmark area
                $currentNode = $textNode;

                while ($currentNode && $currentNode !== $parent) {
                    if ($currentNode === $startNode || $this->isAfterNode($currentNode, $startNode)) {
                        $foundStart = true;
                    }
                    if ($currentNode === $endNode || $this->isAfterNode($endNode, $currentNode)) {
                        $foundEnd = true;
                        break 2;
                    }
                    $currentNode = $currentNode->parentNode;
                }

                if ($foundStart && ! $foundEnd) {
                    $text .= $textNode->textContent;
                }
            }

            if ($foundStart) {
                break;
            }

            $parent = $parent->parentNode;
        }

        // Simplified approach: just get text from the paragraph containing the bookmark
        if (empty($text)) {
            $paragraph = $start->parentNode;
            if ($paragraph) {
                $textNodes = $xpath->query('.//w:t', $paragraph);
                foreach ($textNodes as $textNode) {
                    $text .= $textNode->textContent;
                }
            }
        }

        return trim($text);
    }

    /**
     * Check if node A comes after node B in document order.
     */
    private function isAfterNode(\DOMNode $a, \DOMNode $b): bool
    {
        return ($a->compareDocumentPosition($b) & \DOMNode::DOCUMENT_POSITION_PRECEDING) !== 0;
    }
}
