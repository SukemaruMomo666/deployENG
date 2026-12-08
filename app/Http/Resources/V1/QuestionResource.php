<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdminRoute = $request->user()?->role === 'admin' && $request->is('api/v1/admin/*');

        $matchingPrompts = null;
        if ($this->mode === 'vocabulary_matching' && is_array($this->options_json)) {
            $terms = array_values($this->options_json['terms'] ?? []);
            $defs = array_values($this->options_json['definitions'] ?? []);
            // Deterministic rotation so definitions order never matches left-side index trivially
            if (count($defs) > 1) {
                $offset = ($this->id % (count($defs) - 1)) + 1;
                $defs = array_merge(array_slice($defs, $offset), array_slice($defs, 0, $offset));
            }
            $matchingPrompts = [
                'terms' => $terms,
                'definitions' => $defs,
            ];
        }

        return [
            'id' => $this->id,
            'schema_version' => $this->schema_version ?? '1.0',
            'learning_category_id' => $this->learning_category_id,
            'learning_lesson_id' => $this->learning_lesson_id,
            'mode' => $this->mode,
            'difficulty' => $this->difficulty,
            'language_level' => $this->language_level ?? 'intermediate',
            'prompt' => $this->prompt,
            'context_sentence' => $this->context_sentence,
            'learning_objective' => $this->learning_objective,
            'time_limit_seconds' => (int) ($this->time_limit_seconds ?? 30),
            'xp_reward' => (int) ($this->xp_reward ?? 20),
            'audio_text' => $this->audio_text,
            'media_url' => $this->media_url,
            'media_type' => $this->media_type,
            'source' => $this->source,
            'matching_prompts' => $this->when($matchingPrompts !== null, $matchingPrompts),
            'options' => $this->mode === 'vocabulary_matching'
                ? []
                : $this->whenLoaded('options', function () use ($isAdminRoute) {
                    if ($this->options->isEmpty() && is_array($this->options_json)) {
                        return $this->options_json;
                    }

                    return $this->options->map(function ($opt) use ($isAdminRoute) {
                        $item = [
                            'id' => $opt->id,
                            'option_key' => $opt->option_key,
                            'label' => $opt->label,
                            'sort_order' => $opt->sort_order,
                        ];
                        if ($isAdminRoute) {
                            $item['is_correct'] = (bool) $opt->is_correct;
                        }

                        return $item;
                    })->values();
                }, fn () => $this->options_json ?? []),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->pluck('tag')->values()),
            'explanation' => $this->when($isAdminRoute, $this->explanation),
            'is_approved' => $this->when($isAdminRoute, (bool) $this->is_approved),
            'category' => new LearningCategoryResource($this->whenLoaded('learningCategory')),
        ];
    }
}
