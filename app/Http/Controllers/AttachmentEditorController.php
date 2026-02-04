<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Services\DocumentSectionParser;
use App\Services\OnlyOfficeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AttachmentEditorController extends Controller
{
    public function __construct(
        private OnlyOfficeService $onlyOfficeService,
        private DocumentSectionParser $sectionParser
    ) {}

    /**
     * Display the ONLYOFFICE editor for an attachment.
     */
    public function editor(Attachment $attachment): View
    {
        // Use internal URL for callback (Docker needs to reach Laravel)
        $callbackUrl = $this->onlyOfficeService->getInternalCallbackUrl($attachment);

        $editorConfig = $this->onlyOfficeService->getEditorConfig($attachment, $callbackUrl);

        return view('attachments.editor', [
            'attachment' => $attachment,
            'editorConfig' => $editorConfig,
            'serverUrl' => $this->onlyOfficeService->getServerUrl(),
        ]);
    }

    /**
     * Handle ONLYOFFICE document save callback.
     *
     * ONLYOFFICE sends callback when document is saved/closed:
     * - status 2: document is ready for saving
     * - status 6: document is being edited (no action needed)
     */
    public function callback(Request $request, Attachment $attachment): JsonResponse
    {
        $status = $request->input('status');
        $downloadUrl = $request->input('url');

        Log::info('ONLYOFFICE callback', [
            'attachment_id' => $attachment->id,
            'status' => $status,
        ]);

        // Status 2 means the document is ready for saving
        if ($status === 2 && $downloadUrl) {
            try {
                $content = file_get_contents($downloadUrl);

                if ($content !== false) {
                    Storage::disk('public')->put($attachment->file_path, $content);
                    $attachment->touch();

                    Log::info('Document saved successfully', ['attachment_id' => $attachment->id]);

                    // Sync section content from document to database
                    $syncResult = $this->sectionParser->syncSectionsFromDocument($attachment);

                    Log::info('Section sync result', [
                        'attachment_id' => $attachment->id,
                        'result' => $syncResult,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to save document', [
                    'attachment_id' => $attachment->id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json(['error' => 1]);
            }
        }

        return response()->json(['error' => 0]);
    }
}
