<?php

namespace App\Events;

use App\Enums\ImageStatus;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ImageStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $imageId,
        public ImageStatus $status,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.images')];
    }
}
