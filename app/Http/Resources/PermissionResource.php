<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Shape of a permission in API responses.
 * "group" is the part of the name before the dot (appointments.cancel-own => appointments).
 */
class PermissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'group' => Str::before($this->name, '.'),
        ];
    }
}
