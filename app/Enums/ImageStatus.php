<?php

namespace App\Enums;

enum ImageStatus: string
{
    case STAGED = 'staged';
    case PROCESSING = 'processing';
    case COMPLETE = 'complete';
    case FAILED = 'failed';
}
