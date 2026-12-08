<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\QuestionResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $questions = Question::with(['options', 'tags', 'learningCategory'])
            ->where('is_approved', true)
            ->when($request->query('mode'), fn ($q, $m) => $q->where('mode', $m))
            ->when($request->query('difficulty'), fn ($q, $d) => $q->where('difficulty', $d))
            ->when($request->query('category'), fn ($q, $c) => $q->whereHas('learningCategory', fn ($lc) => $lc->where('slug', $c)))
            ->when($request->query('tag'), fn ($q, $t) => $q->whereHas('tags', fn ($qt) => $qt->where('tag', $t)))
            ->latest('id')
            ->limit(min(50, max(1, (int) $request->query('limit', 20))))
            ->get();

        return response()->json([
            'questions' => QuestionResource::collection($questions),
        ]);
    }

    public function show(Question $question): JsonResponse
    {
        abort_unless($question->is_approved, 404);
        $question->load(['options', 'tags', 'learningCategory']);

        return response()->json([
            'question' => new QuestionResource($question),
        ]);
    }
}
