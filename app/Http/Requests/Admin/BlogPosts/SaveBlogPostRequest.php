<?php

namespace App\Http\Requests\Admin\BlogPosts;

use App\Data\BlogPostData;
use App\Models\BlogPost;
use App\Rules\SafeMarkdown;
use App\Support\TitleSlug;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBlogPostRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        if ($this->input('slug') === null) {
            $this->merge(['slug' => $this->postBeingEdited()->slug ?? (is_string($title) ? TitleSlug::from($title) : '')]);
        }
    }

    private function postBeingEdited(): ?BlogPost
    {
        $post = $this->route('blogPost');

        return $post instanceof BlogPost ? $post : null;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $uniqueSlug = Rule::unique('blog_posts', 'slug');
        $post = $this->postBeingEdited();

        if ($post !== null) {
            $uniqueSlug->ignore($post);
        }

        return [
            'title' => ['bail', 'required', 'string', 'max:255', new SafeMarkdown],
            'slug' => ['bail', 'required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $uniqueSlug],
            'summary' => ['bail', 'required', 'string', 'max:5000', new SafeMarkdown],
            'body' => ['bail', 'required', 'string', 'max:100000', new SafeMarkdown],
            'published_at' => [
                'nullable', 'string',
                'date_format:Y-m-d H:i:s,Y-m-d\TH:i,Y-m-d\TH:i:s,Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z,Y-m-d\TH:i:s.u\Z,Y-m-d\TH:i:s.v\Z',
            ],
        ];
    }

    public function blogPostData(): BlogPostData
    {
        $input = $this->safe();
        $publishedAt = $input->filled('published_at')
            ? CarbonImmutable::parse($input->string('published_at')->toString())->utc()
            : null;

        return new BlogPostData(
            title: $input->string('title')->toString(),
            slug: $input->string('slug')->toString(),
            summary: $input->string('summary')->toString(),
            body: $input->string('body')->toString(),
            publishedAt: $input->has('published_at') ? $publishedAt : $this->postBeingEdited()?->published_at,
        );
    }
}
