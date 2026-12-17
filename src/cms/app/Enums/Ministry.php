<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Collection;

use function __;
use function sprintf;

enum Ministry: string implements HasLabel
{
    case AZ = 'az';
    case BZK = 'bzk';
    case BZ = 'bz';
    case DEF = 'def';
    case EZK = 'ezk';
    case FIN = 'fin';
    case IENW = 'ienw';
    case JENV = 'jenv';
    case LVVN = 'lvvn';
    case OCW = 'ocw';
    case SZW = 'szw';
    case VWS = 'vws';

    public function getLabel(): string
    {
        return __(sprintf('ministry.%s', $this->value));
    }

    /**
     * @param Collection<int, self>|null $ministries
     */
    public static function joinLabels(?Collection $ministries): ?string
    {
        return $ministries?->map(static fn (self $ministry): string => $ministry->getLabel())->implode(', ');
    }
}
