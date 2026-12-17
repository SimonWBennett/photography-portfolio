<?php

namespace App\Http\Requests\Admin\Pages;

use App\Concerns\ValidatesPublicationTime;
use App\Data\PageData;
use App\Models\Page;
use App\Rules\SafeMarkdown;
use App\Support\PageSlugs;
use App\Support\TitleSlug;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePageRequest extends FormRequest
{
    use ValidatesPublicationTime;

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        if ($this->input('slug') === null) {
            $this->merge(['slug' => $this->pageBeingEdited()->slug ?? (is_string($title) ? TitleSlug::from($title) : '')]);
        }
    }

    private function pageBeingEdited(): ?Page
    {
        $page = $this->route('page');

        return $page instanceof Page ? $page : null;
    }

    /** @return array<string, array<mixed>> */
    public function rules(PageSlugs $slugs): array
    {
        $uniqueSlug = Rule::unique('pages', 'slug');
        $page = $this->pageBeingEdited();

        if ($page !== null) {
            $uniqueSlug->ignore($page);
        }

        return [
            'title' => ['bail', 'required', 'string', 'max:255', new SafeMarkdown],
            'slug' => [
                'bail', 'required', 'string', 'max:255', 'regex:/\A'.PageSlugs::PATTERN.'\z/',
                function (string $attribute, mixed $value, Closure $fail) use ($slugs): void {
                    if ($slugs->reserved($value)) {
                        $fail('This slug is reserved.');
                    }
                },
                $uniqueSlug,
            ],
            'body' => ['bail', 'required', 'string', 'max:100000', new SafeMarkdown],
            'published_at' => $this->publicationRules(),
        ];
    }

    public function pageData(): PageData
    {
        $input = $this->safe();

        return new PageData(
            title: $input->string('title')->toString(),
            slug: $input->string('slug')->toString(),
            body: $input->string('body')->toString(),
            publishedAt: $this->publicationTime($this->pageBeingEdited()?->published_at),
        );
    }
}
