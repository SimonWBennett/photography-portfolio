<?php

namespace App\Models;

use App\Concerns\ReferencesImages;
use Database\Factories\BlogPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['title', 'slug', 'summary', 'body', 'published_at'])]
class BlogPost extends Model
{
    /** @use HasFactory<BlogPostFactory> */
    use HasFactory;

    use ReferencesImages;
    use SoftDeletes;

    /** @return array{published_at: string} */
    protected function casts(): array
    {
        return ['published_at' => 'immutable_datetime'];
    }
}
