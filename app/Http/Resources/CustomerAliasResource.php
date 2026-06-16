<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAliasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'alias_name' => $this->alias_name,
            'alias_type' => $this->alias_type?->value,
            'alias_type_label' => $this->alias_type?->label(),
        ];
    }
}
