<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningLessonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'learning_category_id' => $this->learning_category_id,
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'difficulty' => $this->difficulty,
            'estimated_minutes' => (int) $this->estimated_minutes,
            'xp_reward' => (int) $this->xp_reward,
            'sort_order' => (int) $this->sort_order,
            'is_published' => (bool) $this->is_published,
            'category' => new LearningCategoryResource($this->whenLoaded('category')),
        ];
    }
}
