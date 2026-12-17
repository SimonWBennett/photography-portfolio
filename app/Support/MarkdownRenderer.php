<?php

namespace App\Support;

use Illuminate\Support\Str;

final class MarkdownRenderer
{
    public function render(string $body): string
    {
        return Str::markdown($body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ], [new MarkdownImageExtension]);
    }
}
