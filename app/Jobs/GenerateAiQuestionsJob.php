<?php

namespace App\Jobs;

use App\Services\Ai\AiQuestionGenerationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class GenerateAiQuestionsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 30;

    public function __construct(
        public string $jobId,
        public int $userId,
        public string $category,
        public string $difficulty,
        public string $learningLevel,
        public int $count,
        public array|string|null $learningObjectives = null
    ) {}

    public function handle(AiQuestionGenerationService $generator): void
    {
        $result = $generator->generate(
            category: $this->category,
            difficulty: $this->difficulty,
            learningLevel: $this->learningLevel,
            count: $this->count,
            learningObjectives: $this->learningObjectives,
            userId: $this->userId
        );

        Cache::put("ai_job:{$this->jobId}", [
            'job_id' => $this->jobId,
            'user_id' => $this->userId,
            'status' => 'completed',
            'result' => $result,
            'completed_at' => now()->toIso8601String(),
        ], 1800);
    }
}
