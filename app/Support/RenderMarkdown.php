<?php

namespace App\Support;

use Illuminate\Support\Str;

final class RenderMarkdown
{
    public function render(string $body): string
    {
        return Str::markdown($body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ], [new BlogImageExtension]);
    }
}
