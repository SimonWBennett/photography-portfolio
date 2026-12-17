<?php

namespace App\Http\Controllers;

use App\Actions\Pages\GetPublishedPageAction;
use App\Support\MarkdownRenderer;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function show(string $fallbackPlaceholder, GetPublishedPageAction $getPage, MarkdownRenderer $markdown): Response
    {
        $page = $getPage->handle($fallbackPlaceholder);

        return Inertia::render('pages/show', [
            'title' => $page->title,
            'bodyHtml' => $markdown->render($page->body),
        ]);
    }
}
