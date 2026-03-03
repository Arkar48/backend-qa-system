<?php

namespace App\Http\Controllers\Api;

use App\Models\Idea;
use App\Models\IdeaAttachment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class IdeaController extends Controller
{

    public function store(Request $request)
    {
        Log::info('Idea submission request', ['request' => $request->all()]);
        $validator = Validator::make($request->all(), [
            'title'          => 'required|string|max:100',
            'content'        => 'nullable|string|min:50',
            'academic_year_id' => 'required|exists:academic_years,id',
            // Support single or multiple categories
            'category_id'    => 'nullable|exists:categories,id',
            'category_ids'   => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
            'anonymous'      => 'boolean',
            // 'department_id'  => 'nullable|exists:departments,id',
            // Support both single file and multiple files
            'attachments'    => 'nullable',
            'attachments.*'  => 'file|max:5120',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = Auth::user();

        $idea = Idea::create([
            'user_id'          => $user->id,
            'academic_year_id' => $request->academic_year_id,
            'title'            => $request->title,
            // 'content'          => $request->content,
            'content'   => $request->get('content'),

            'is_annoymous'     => $request->boolean('anonymous'),
            'status'           => 'ACTIVE',
        ]);

        // Attach categories (single or multiple)
        $categoryIds = [];
        if ($request->filled('category_ids')) {
            $categoryIds = $request->input('category_ids', []);
        } elseif ($request->filled('category_id')) {
            $categoryIds = [$request->category_id];
        }

        if (!empty($categoryIds)) {
            $idea->categories()->sync($categoryIds);
        }

        if ($request->hasFile('attachments')) {
            $files = $request->file('attachments');

            // If a single file was uploaded, wrap it in an array
            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                $path = $file->store('attachments', 'public');

                IdeaAttachment::create([
                    'idea_id'    => $idea->id,
                    'file_path'  => $path,
                    'file_name'  => $file->getClientOriginalName(),
                    'is_deleted' => false,
                ]);
            }
        }

        $idea->load([
            'user:id,name',
            'user.department:id,name',
            'categories:id,name',
            'attachments',
        ]);

        if ($idea->anonymous) {
            $idea->author_name = "Anonymous";
            $idea->makeHidden(['user']);
        } else {
            $idea->author_name = $idea->user->name ?? null;
        }

        return response()->json([
            'status'  => true,
            'message' => 'Idea submitted successfully',
            'data'    => $idea,
        ], 201);
    }


    public function index(Request $request)
    {
        $query = Idea::with([
            'user:id,name',
            'user.department:id,name',
            'categories:id,name',
            'comments.user:id,name',
            'attachments',
        ])
            ->withCount([
                'votes as up_votes' => function ($q) {
                    $q->where('type', 'LIKE');
                }
            ])
            ->withCount([
                'votes as down_votes' => function ($q) {
                    $q->where('type', 'DISLIKE');
                }
            ]);


        if ($request->category_id) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('categories.id', $request->category_id);
            });
        }


        if ($request->filter === 'popular') {
            $query->orderByDesc('up_votes');
        }


        if ($request->filter === 'latest') {
            $query->orderByDesc('created_at');
        }

        $ideas = $query->paginate(5);

        $ideas->getCollection()->transform(function ($idea) {

            // IDEA anonymous check
            if ($idea->anonymous) {
                $idea->author_name = "Anonymous";
                $idea->makeHidden(['user']);
            } else {
                $idea->author_name = $idea->user->name ?? null;
            }

            // COMMENTS anonymous check
            foreach ($idea->comments as $comment) {
                if ($comment->anonymous) {
                    $comment->author_name = "Anonymous";
                    $comment->makeHidden(['user']);
                } else {
                    $comment->author_name = $comment->user->name ?? null;
                }
            }

            return $idea;
        });

        return response()->json($ideas);
    }


    public function show($id)
    {
        $idea = Idea::with([
            'user:id,name',
            'user.department:id,name',
            'categories:id,name',
            'comments.user:id,name',
            'attachments',
            'votes'
        ])
            ->find($id);

        if (!$idea) {
            return response()->json([
                'status'  => false,
                'message' => 'Idea not found',
            ], 404);
        }

        // Increase view count
        $idea->increment('view_count');

        // IDEA anonymous check
        if ($idea->is_annoymous) {
            $idea->author_name = "Anonymous";
            $idea->makeHidden(['user']);
        } else {
            $idea->author_name = $idea->user->name ?? null;
        }

        // COMMENT anonymous check
        foreach ($idea->comments as $comment) {
            if ($comment->is_annoymous) {
                $comment->author_name = "Anonymous";
                $comment->makeHidden(['user']);
            } else {
                $comment->author_name = $comment->user->name ?? null;
            }
        }

        return response()->json([
            'status' => true,
            'data'   => $idea,
        ]);
    }
}
