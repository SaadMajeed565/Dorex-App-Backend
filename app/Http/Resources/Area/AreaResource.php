<?php

namespace App\Http\Resources\Area;

use App\Http\Resources\BaseResource;

class AreaResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'parent_id'     => $this->parent_area_id,
            'coverage_map'  => $this->coverage_map, // already cast to array
            'children'      => AreaResource::collection($this->whenLoaded('children')),
            'parent'        => new AreaResource($this->whenLoaded('parent')),
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}

