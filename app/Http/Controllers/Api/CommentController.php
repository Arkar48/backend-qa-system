<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Idea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentController extends Controller
{

    public function store(Request $request, $ideaId)
    {
        $request->validate([
            'content' => 'required|string',
            'is_annoymous' => 'boolean',
            'is_anonymous' => 'boolean',
        ]);

        $idea = Idea::findOrFail($ideaId);
        $user = Auth::user();

        $isAnonymous = $request->boolean('is_annoymous') || $request->boolean('is_anonymous');

        $comment = Comment::create([
            'idea_id'   => $idea->id,
            'user_id'   => $user->id,
            'content'   => $request->get('content'),
            'is_annoymous' => $isAnonymous,
            'is_deleted'   => false,
        ]);

        return response()->json([
            'message' => 'Comment added successfully',
            'comment' => $comment
        ], 201);
    }

    // GET /api/ideas/{id}/comments
    public function index($ideaId)
    {
        $comments = Comment::where('idea_id', $ideaId)
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->get();



        return response()->json($comments);
    }
}
