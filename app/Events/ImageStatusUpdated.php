<?php

namespace App\Events;

use App\Enums\ImageStatus;
use App\Support\ImageChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ImageStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public string $imageSlug,
        public ImageStatus $status,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel(ImageChannel::name())];
    }
}
