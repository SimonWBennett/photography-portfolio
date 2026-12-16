<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class AdminUserResource extends JsonResource
{
    /** @return array{id:int,name:string,email:string,email_verified_at:?string,created_at:?string,updated_at:?string,suspended:bool,canChangeSuspension:bool,canRevokeSessions:bool} */
    public function toArray(Request $request): array
    {
        return [
            ...UserResource::make($this->resource)->toArray($request),
            'suspended' => $this->suspended,
            'canRevokeSessions' => $request->user()->can('revokeSessions', $this->resource),
            'canChangeSuspension' => $request->user()->can('changeSuspension', $this->resource),
        ];
    }
}
