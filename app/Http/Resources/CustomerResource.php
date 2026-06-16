<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'anchor_type' => $this->anchor_type?->value,
            'anchor_type_label' => $this->anchor_type?->label(),
            'display_name' => $this->display_name,
            'real_name' => $this->real_name,
            'phone' => $this->phone,
            'line_user_id' => $this->line_user_id,
            'source' => $this->source,
            'tags' => $this->tags ?? [],
            'aliases' => CustomerAliasResource::collection($this->whenLoaded('aliases')),
            'created_at' => $this->created_at,
        ];
    }
}
