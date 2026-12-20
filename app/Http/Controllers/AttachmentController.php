<?php

namespace App\Http\Controllers;

use App\Models\ChatMessageAttachment;
use App\Models\ReleaseAttachment;
use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function downloadTicketAttachment(Request $request, TicketAttachment $attachment): StreamedResponse
    {
        $ticket = $attachment->ticket;
        $user = $request->user();

        if (! $user || ! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.view', $ticket->project_id)) {
            abort(403);
        }

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function previewTicketAttachment(Request $request, TicketAttachment $attachment): BinaryFileResponse
    {
        $ticket = $attachment->ticket;
        $user = $request->user();

        if (! $user || ! $user->canAccessProject($ticket->project_id) || ! $user->hasScopedPermission('ticket.view', $ticket->project_id)) {
            abort(403);
        }

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($attachment->file_path), [
            'Content-Type' => $attachment->mime,
        ]);
    }

    public function downloadReleaseAttachment(Request $request, ReleaseAttachment $attachment): StreamedResponse
    {
        $release = $attachment->release;
        $user = $request->user();

        if (! $user || ! $user->canAccessProject($release->project_id) || ! $user->hasScopedPermission('release.view', $release->project_id)) {
            abort(403);
        }

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function downloadChatAttachment(Request $request, ChatMessageAttachment $attachment): StreamedResponse
    {
        $group = $attachment->message->group;
        $user = $request->user();

        if (! $user || ! $user->can('view', $group)) {
            abort(403);
        }

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}
