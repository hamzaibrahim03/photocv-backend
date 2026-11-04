<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use App\Models\CompetitionMembersEntry;
use App\Models\Comment;
use Illuminate\Http\Request;

class CompetitionEntryCommentController extends Controller
{
    /**
     * Store a real comment on a competition entry.
     *
     * Used by CommentsDrawResult.jsx (src/Ryton), the competition-results
     * equivalent of PhotoCommentController for the member/club gallery
     * drawers.
     */
    public function store(Request $request, $entryId)
    {
        $entry = CompetitionMembersEntry::find($entryId);

        if (!$entry) {
            return response()->json([
                'success' => false,
                'message' => 'Competition entry not found.',
            ], 404);
        }

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $user = $request->user();

        $comment = Comment::create([
            'record_id' => $entry->id,
            'record_type' => 'competition_entry',
            'comment_type' => 'comment',
            'comment' => $validated['body'],
            'interacted_by' => $user?->id,
            'is_published' => true,
        ]);

        $comment->loadMissing('user');

        return response()->json([
            'success' => true,
            'message' => 'Comment posted successfully.',
            'data' => [
                'id' => $comment->id,
                'comment' => $comment->comment,
                'posted_by' => $comment->user->username ?? $user?->username ?? 'Unknown',
                'posted_by_id' => $comment->user->id ?? $user?->id,
                'posted_at' => $comment->created_at->toDateTimeString(),
            ],
        ], 201);
    }
}
