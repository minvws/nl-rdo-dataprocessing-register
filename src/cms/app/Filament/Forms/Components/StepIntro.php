<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use Filament\Schemas\Components\Component;

use function app;
use function e;
use function hash;
use function sprintf;

class StepIntro extends Component
{
    protected string $view = 'filament.schemas.components.step-intro';

    private string $content = '';

    final public function __construct()
    {
    }

    public static function make(?string $intro = null, ?string $extraInfo = null): static
    {
        $static = app(static::class);
        $static->configure();
        $static->content = sprintf('%s%s', $intro === null ? '' : sprintf('<p class="mb-4">%s</p>', e($intro)), $extraInfo);

        return $static;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getContentId(): string
    {
        return 'step-intro-' . hash('xxh3', $this->content);
    }
}
