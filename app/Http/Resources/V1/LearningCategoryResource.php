<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'color_hex' => $this->color_hex,
            'sort_order' => $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'lessons_count' => $this->whenCounted('lessons'),
            'lessons' => LearningLessonResource::collection($this->whenLoaded('lessons')),
        ];
    }
}
