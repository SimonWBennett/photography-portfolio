<?php

namespace App\Console\Commands;

use App\Enums\ImageStatus;
use App\Models\BlogPost;
use App\Models\Image;
use App\Models\Page;
use App\Support\MarkdownImageExtension;
use App\Support\MarkdownRenderer;
use App\Support\PhotographFiles;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

#[Signature('app:protect-photographs {--dry-run : Inspect without changing files or records}')]
#[Description('Move legacy photographs offline and index Markdown references while writers and workers are stopped')]
final class ProtectPhotographs extends Command
{
    public function handle(): int
    {
        $failures = 0;
        $dry = (bool) $this->option('dry-run');
        $this->info($dry ? 'Read-only inspection' : 'Protecting photographs');

        foreach (Media::query()->where('model_type', (new Image)->getMorphClass())->lazyById(100) as $media) {
            try {
                $paths = DB::transaction(fn (): array => $this->protect($media, $dry));
                if (! $dry) {
                    foreach ($paths as $path) {
                        if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
                            throw new RuntimeException("Cannot remove legacy file $path");
                        }
                    }
                }
            } catch (Throwable $error) {
                $this->error("Media {$media->id}: ".$error->getMessage());
                $failures++;
            }
        }

        if (! $dry) {
            $public = Storage::disk('public');
            foreach ($public->directories() as $directory) {
                if (ctype_digit($directory) && $public->allFiles($directory)) {
                    $this->error("Review remaining public files in $directory before reopening access.");
                    $failures++;
                }
            }
        }

        foreach (Image::withTrashed()->whereDoesntHave('media')->lazyById() as $image) {
            $this->error("Image {$image->id}: missing media row");
            $failures++;
        }

        foreach ([BlogPost::class, Page::class] as $type) {
            foreach ($type::withTrashed()->lazyById(100) as $content) {
                try {
                    DB::transaction(function () use ($content, $dry): void {
                        $record = $content::withTrashed()->lockForUpdate()->findOrFail($content->id);
                        $references = new MarkdownImageExtension;
                        app(MarkdownRenderer::class)->render($record->body, $references);
                        if ($references->legacyUrls) {
                            $this->line("Rewrite legacy URLs in {$record->getTable()} {$record->id}");
                        }
                        if (! $dry) {
                            $record->body = $references->replaceLegacyUrls($record->body);
                            if ($record->isDirty('body')) {
                                $record->saveOrFail();
                            } else {
                                $record->images()->sync(array_unique($references->imageIds));
                            }
                        }
                    });
                } catch (Throwable $error) {
                    $this->error("$type {$content->id}: ".$error->getMessage());
                    $failures++;
                }
            }
        }

        $this->info("Finished with $failures failures.");

        return $failures ? self::FAILURE : self::SUCCESS;
    }

    /** @return list<string> */
    private function protect(Media $candidate, bool $dry): array
    {
        $image = Image::withTrashed()->lockForUpdate()->findOrFail($candidate->model_id);
        $media = $image->media()->lockForUpdate()->sole();
        if ($candidate->id !== $media->id || $media->collection_name !== 'images'
            || ! in_array($media->disk, ['photographs', 'public'], true)
            || ! in_array($media->conversions_disk, [null, 'photographs', 'public'], true)
            || $image->filename !== $media->file_name || ! preg_match('/^[\w .-]+\.jpe?g$/iD', $media->file_name)) {
            throw new RuntimeException('Unexpected collection, disk or filename. Inspect manually.');
        }

        $public = Storage::disk('public');
        $private = Storage::disk('photographs');
        $master = $media->getPathRelativeToRoot();
        $source = $public->exists($master) ? $public : $private;
        if (! $source->exists($master) || $source->size($master) !== $media->size
            || ! ($dimensions = PhotographFiles::jpegDimensions($source->path($master)))) {
            throw new RuntimeException('Missing or invalid JPEG or size mismatch.');
        }
        if ($private->exists($master) && $source->checksum($master, ['checksum_algo' => 'sha256']) !== $private->checksum($master, ['checksum_algo' => 'sha256'])) {
            throw new RuntimeException('Conflicting private JPEG. Both files retained.');
        }

        $paths = [$master];
        $generate = [];
        $copy = [];
        foreach (array_keys(Image::CONVERSIONS) as $variant) {
            $path = $media->getPathRelativeToRoot($variant);
            $paths[] = $path;
            if (! PhotographFiles::isCleanWebp($private->path($path))) {
                if ($media->hasGeneratedConversion($variant) && PhotographFiles::isCleanWebp($public->path($path))) {
                    $copy[] = $path;
                } else {
                    $generate[] = $variant;
                }
            }
        }

        $this->line("Media {$media->id} on {$media->disk}, regenerate ".count($generate).' variants.');
        if ($dry) {
            return [];
        }

        if (! $private->exists($master)) {
            $this->copyVerified($master);
        }
        foreach ($copy as $path) {
            $this->copyVerified($path);
        }

        $media->custom_properties = [...$media->custom_properties, ...$dimensions];
        $media->disk = $media->conversions_disk = 'photographs';
        if ($generate) {
            $conversions = ConversionCollection::createForMedia($media)->filter(fn ($conversion): bool => in_array($conversion->getName(), $generate, true));
            app(FileManipulator::class)->performConversions($conversions, $media);
        }
        foreach (array_keys(Image::CONVERSIONS) as $name) {
            if (! PhotographFiles::isCleanWebp($media->getPath($name))) {
                throw new RuntimeException("Cannot verify $name");
            }
        }

        $media->generated_conversions = array_fill_keys(array_keys(Image::CONVERSIONS), true);
        if ($media->isDirty()) {
            if (! $media->saveQuietly()) {
                throw new RuntimeException('Unable to save storage references.');
            }
        }
        if ($image->status !== ImageStatus::COMPLETE) {
            $image->status = ImageStatus::COMPLETE;
            $image->saveOrFail();
        }

        return $paths;
    }

    private function copyVerified(string $path): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('photographs');
        $temporary = $path.'.part';
        $stream = $public->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException("Unable to read $path");
        }
        try {
            if (! $private->put($temporary, $stream)
                || $public->checksum($path, ['checksum_algo' => 'sha256']) !== $private->checksum($temporary, ['checksum_algo' => 'sha256'])
                || ! $private->move($temporary, $path)) {
                throw new RuntimeException("Copy failed for $path");
            }
        } finally {
            fclose($stream);
            $private->delete($temporary);
        }
    }
}
