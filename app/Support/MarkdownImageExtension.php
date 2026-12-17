<?php

namespace App\Support;

use App\Models\Image;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image as MarkdownImage;
use League\CommonMark\Extension\ExtensionInterface;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class MarkdownImageExtension implements ExtensionInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->useSmallImages(...));
    }

    private function useSmallImages(DocumentParsedEvent $event): void
    {
        $images = [];

        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof MarkdownImage) {
                continue;
            }

            $url = $node->getUrl();
            if (preg_match('~/([0-9]+)/(?:conversions/)?[^/?#]+$~', $url, $matches)) {
                $images[(int) $matches[1]][] = $node;
            }
        }

        if ($images === []) {
            return;
        }

        $photos = Media::query()
            ->whereKey(array_keys($images))
            ->where('model_type', (new Image)->getMorphClass())
            ->where('collection_name', 'images')
            ->get();

        foreach ($photos as $photo) {
            if (! $photo->hasGeneratedConversion('small')) {
                continue;
            }

            $sources = [
                $photo->getFullUrl(),
                $photo->getFullUrl('medium'),
                $photo->getFullUrl('large'),
            ];

            foreach ($images[$photo->id] as $image) {
                if (in_array(url($image->getUrl()), $sources, true)) {
                    $image->setUrl($photo->getFullUrl('small'));
                }
            }
        }
    }
}
