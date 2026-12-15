<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Inline\AbstractWebResource;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Parser\MarkdownParser;

class SafeMarkdown implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8') || ! $this->isSafe($value)) {
            $fail('The :attribute must not contain HTML, JavaScript or unsafe links.');
        }
    }

    private function isSafe(string $markdown): bool
    {
        $decoded = html_entity_decode($markdown, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $decoded)
            || preg_match('~<(?:[!?/]|[a-z][\w-]*(?=[\s/>]))~i', $decoded)
            || $this->containsScript($decoded)) {
            return false;
        }

        $environment = new Environment(['max_nesting_level' => 50, 'max_delimiters_per_line' => 1000]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $document = (new MarkdownParser($environment))->parse($markdown);

        foreach ($document->getReferenceMap() as $reference) {
            if (! $this->isSafeUrl($reference->getDestination())) {
                return false;
            }
        }

        foreach ($document->iterator() as $node) {
            if ($node instanceof HtmlBlock || $node instanceof HtmlInline) {
                return false;
            }

            if ($node instanceof FencedCode && in_array(strtolower($node->getInfoWords()[0] ?? ''), ['js', 'javascript', 'jsx', 'mjs'], true)) {
                return false;
            }

            if ($node instanceof AbstractWebResource && ! $this->isSafeUrl($node->getUrl())) {
                return false;
            }
        }

        return true;
    }

    private function containsScript(string $text): bool
    {
        return preg_match('/(?:java|vb)script\s*:/i', $text) === 1
            || preg_match('/\b(?:alert|eval|prompt|confirm|setTimeout|setInterval)\s*\(/i', $text) === 1
            || preg_match('/\b(?:window|document|globalThis)\s*(?:\.\s*\w|\[)/', $text) === 1
            || preg_match('/\bon(?:error|load|click|mouseover|focus)\s*=/i', $text) === 1;
    }

    private function isSafeUrl(string $url): bool
    {
        $url = rawurldecode(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (str_contains($url, '\\') || str_starts_with(ltrim($url), '//') || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        return ! preg_match('~^[^/?#]*:~', $url) || preg_match('~^https?://[^/\s]+~i', $url) === 1;
    }
}
