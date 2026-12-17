<?php

namespace App\Models;

use App\Concerns\ReferencesImages;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'slug', 'body', 'published_at'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use ReferencesImages;
    use SoftDeletes;

    /** @param Builder<Page> $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('published_at', '<=', now());
    }

    public function publicUrl(): string
    {
        return route('pages.show', ['fallbackPlaceholder' => $this->slug], absolute: false);
    }

    /** @return array{published_at: string} */
    protected function casts(): array
    {
        return ['published_at' => 'immutable_datetime'];
    }
}
