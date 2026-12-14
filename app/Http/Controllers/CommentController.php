<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Comments on pages and issues (one endpoint for every commentable type). */
class CommentController extends Controller
{
    public function store(CommentRequest $request): JsonResponse
    {
        $comment = $request->commentable()->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return CommentResource::make($comment->load('user'))->response()->setStatusCode(201);
    }

    public function update(CommentRequest $request, Comment $comment): CommentResource
    {
        $this->authorizeAuthor($request, $comment);
        $comment->update(['body' => $request->validated('body')]);

        return CommentResource::make($comment->load('user'));
    }

    public function destroy(Request $request, Comment $comment): Response
    {
        $this->authorizeAuthor($request, $comment);
        $comment->delete();

        return response()->noContent();
    }

    private function authorizeAuthor(Request $request, Comment $comment): void
    {
        abort_unless($comment->user_id === $request->user()->id, 403, 'Only the author can change this comment.');
    }
}
