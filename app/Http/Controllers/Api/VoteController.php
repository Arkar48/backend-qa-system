<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Idea;
use App\Models\Vote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VoteController extends Controller
{
    public function vote(Request $request)
    {
        $request->validate([
            'idea_id' => 'required|exists:ideas,id',
            'type' => 'required|in:LIKE,DISLIKE'
        ]);

        $user = Auth::user();
        $idea = Idea::findOrFail($request->idea_id);

        // Check if user already voted
        $existing = Vote::where('idea_id', $idea->id)
                        ->where('user_id', $user->id)
                        ->first();

        if ($existing) {

            // 👉 If user clicks the SAME vote → UNDO VOTE
            if ($existing->type === $request->type) {
                $existing->delete();

                return response()->json([
                    'message' => 'Vote removed',
                    'vote' => null
                ]);
            }

            // 👉 If vote is DIFFERENT → CHANGE vote
            $existing->update([
                'type' => $request->type
            ]);

            return response()->json([
                'message' => 'Vote updated',
                'vote' => $existing
            ]);
        }

        // 👉 User has NOT voted yet → ADD NEW VOTE
        $vote = Vote::create([
            'idea_id' => $idea->id,
            'user_id' => $user->id,
            'type' => $request->type
        ]);

        return response()->json([
            'message' => 'Vote added',
            'vote' => $vote
        ]);
    }
}
