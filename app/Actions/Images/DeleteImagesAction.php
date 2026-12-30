<?php

namespace App\Actions\Images;

use App\Actions\DeleteEditorialResourceAction;
use App\Actions\RecordEditorialAuditAction;
use App\Models\Image;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class DeleteImagesAction
{
    public function __construct(private DeleteEditorialResourceAction $delete, private RecordEditorialAuditAction $audit) {}

    public function deleteImage(Image $image, User $actor): void
    {
        $this->delete->handle($actor, $image);
    }

    /**
     * @param  list<string>  $slugs
     */
    public function deleteSelectedImages(array $slugs, User $actor): void
    {
        DB::transaction(function () use ($slugs, $actor): void {
            $images = Image::query()->whereIn('slug', $slugs)->orderBy('id')->lockForUpdate()->get(['id']);
            if ($images->count() !== count($slugs)) {
                throw ValidationException::withMessages(['slugs' => 'One or more selected photographs are no longer available.']);
            }

            Image::query()->whereKey($images->modelKeys())->delete();

            $correlationId = (string) Str::uuid();
            foreach ($images as $image) {
                $this->audit->handle($actor, $image, 'bulk-deleted', $correlationId);
            }
        });
    }
}
