<?php

declare(strict_types=1);

namespace App\Vendor\MediaLibrary;

use App\Enums\RouteName;
use DateTimeInterface;
use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;
use Webmozart\Assert\Assert;

use function route;

class PrivateUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        Assert::notNull($this->media, 'Tried to generate path for media without having media');

        return route(RouteName::MEDIA_PRIVATE, ['media' => $this->media->uuid]);
    }

    /**
     * Returns the same app route as getUrl() instead of a presigned link to the object storage.
     * A presigned link would skip the checks in PrivateMediaController: login, view policy and validated_at.
     * The expiration is ignored because those checks run on every request, so the link itself does not expire.
     *
     * @param array<string, mixed> $options
     */
    public function getTemporaryUrl(DateTimeInterface $expiration, array $options = []): string
    {
        return $this->getUrl();
    }
}
