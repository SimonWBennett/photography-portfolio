<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class PermissionResource extends JsonResource
{
    /** @return array{id:int,name:string,permissions:array<string,string>,editable:bool} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'permissions' => $this->permissions->assignments(),
            'editable' => $request->user()->can('assignPermissions', $this->resource),
        ];
    }
}
