<?php

use App\Models\User;
use App\Support\ImageChannel;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', fn (User $user, string $id): bool => $user->can('verified-session') && (string) $user->id === $id);
$images = static fn (User $user, ?string $generation = null): bool => $user->can('verified-session') && $user->can('images.read') && ImageChannel::name() === ('admin.images'.($generation === null ? '' : '.'.$generation));
Broadcast::channel('admin.images', $images);
Broadcast::channel('admin.images.{generation}', $images);
