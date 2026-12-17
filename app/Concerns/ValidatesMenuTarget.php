<?php

namespace App\Concerns;

use App\Models\MenuItem;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait ValidatesMenuTarget
{
    protected function prepareForValidation(): void
    {
        $href = $this->input('href');
        if (! is_string($href)) {
            return;
        }

        $href = preg_replace('/\s+/u', '-', Str::trim($href));
        if ($href !== null && $href !== '') {
            $this->merge(['href' => Str::start(Str::lower($href), '/')]);
        }
    }

    /** @return array<string, list<mixed>> */
    private function targetRules(): array
    {
        $item = $this->route('menuItem');
        $retaining = $item instanceof MenuItem && $item->page_id !== null
            && is_scalar($this->input('page_id')) && (string) $this->input('page_id') === (string) $item->page_id;

        return [
            'href' => ['bail', 'required_without:page_id', 'nullable', 'string', 'max:255', 'lowercase', 'regex:~\A/\S*\z~u'],
            'page_id' => [
                'bail', 'nullable', 'integer', 'prohibits:href',
                ...($retaining ? [] : [
                    Rule::prohibitedIf(! $this->user()->can('pages.read')),
                    Rule::exists('pages', 'id')->withoutTrashed(),
                ]),
            ],
        ];
    }

    /** @return array{href: ?string, page_id: ?int} */
    public function target(): array
    {
        return [
            'href' => $this->validated('href'),
            'page_id' => $this->filled('page_id') ? $this->integer('page_id') : null,
        ];
    }
}
