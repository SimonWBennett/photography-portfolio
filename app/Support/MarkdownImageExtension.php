<?php

namespace App\Support;

use App\Models\Image;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\AbstractWebResource;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image as MarkdownImage;
use League\CommonMark\Extension\ExtensionInterface;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class MarkdownImageExtension implements ExtensionInterface
{
    /** @var list<int> */
    public array $imageIds = [];

    /** @var array<string,string> */
    public array $legacyUrls = [];

    public function replaceLegacyUrls(string $body): string
    {
        if (! $this->legacyUrls) {
            return $body;
        }

        return preg_replace_callback('~(?<![\w./-])(?:https?://[^/\s]+)?/storage/\d+/(?:conversions/)?[\w.%?-]+~',
            fn (array $match): string => $this->legacyUrls[$match[0]] ?? $match[0], $body);
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, $this->resolve(...));
    }

    private function resolve(DocumentParsedEvent $event): void
    {
        $images = [];
        $legacy = [];
        foreach ($event->getDocument()->iterator() as $node) {
            if (! $node instanceof AbstractWebResource) {
                continue;
            }

            $url = $node->getUrl();
            $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
            if (preg_match('~^/?admin/photographs/\\d+/original/?$~iD', $path)) {
                $node->setUrl(asset('unavailable.svg'));

                continue;
            }
            $host = parse_url($url, PHP_URL_HOST);
            if ($host && ! in_array($host, [parse_url(config('app.url'), PHP_URL_HOST), request()->getHost()], true)) {
                continue;
            }

            if (preg_match('~^/storage/([0-9]+)/(?:conversions/)?[^/]+$~D', $path, $match)) {
                $legacy[(int) $match[1]][] = [$node, $url, $path];
                $node->setUrl(asset('unavailable.svg'));
            } elseif (preg_match('~^/(?:admin/)?photographs/([0-9]+)/([a-z]+)$~D', $path, $match)) {
                $node->setUrl(asset('unavailable.svg'));
                if (isset(Image::CONVERSIONS[$match[2]])) {
                    $images[(int) $match[1]][] = $node;
                }
            }
        }

        if ($legacy) {
            $photos = Media::query()->whereKey(array_keys($legacy))
                ->where('model_type', (new Image)->getMorphClass())->where('collection_name', 'images')->get();
            foreach ($photos as $photo) {
                $paths = [];
                foreach (['', ...array_keys(Image::CONVERSIONS)] as $variant) {
                    $paths[] = '/storage/'.$photo->getPathRelativeToRoot($variant);
                }
                foreach ($legacy[$photo->id] as [$node, $url, $path]) {
                    if (in_array($path, $paths, true)) {
                        $this->legacyUrls[$url] = route('admin.photographs.show', [$photo->model_id, 'medium'], false);
                        $images[$photo->model_id][] = $node;
                    }
                }
            }
        }

        if (! $images) {
            return;
        }

        foreach (Image::withTrashed()->whereKey(array_keys($images))->with('media')->get() as $image) {
            $preview = $image->trashed() ? null : $image->variantUrl(['small', 'medium', 'large']);
            foreach ($images[$image->id] as $node) {
                if ($node instanceof MarkdownImage) {
                    $this->imageIds[] = $image->id;
                }
                if ($preview) {
                    $node->setUrl($preview);
                }
            }
        }
    }
}
