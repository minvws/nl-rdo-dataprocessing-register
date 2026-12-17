<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

use function __;
use function sprintf;

enum PublicationState: string implements HasColor, HasLabel
{
    case PUBLISHED = 'public';
    case SCHEDULED = 'scheduled';
    case NOT_PUBLISHED = 'not_public';

    public function getLabel(): string
    {
        return __(sprintf('static_website.public_from_section.public_state_%s', $this->value));
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PUBLISHED => StateColor::SUCCESS->value,
            self::SCHEDULED => StateColor::WARNING->value,
            self::NOT_PUBLISHED => StateColor::DANGER->value,
        };
    }
}
