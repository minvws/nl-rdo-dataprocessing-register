<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

use function __;
use function sprintf;

enum ProcessingRecordPriority: string implements HasLabel
{
    case HIGH = 'high';
    case MEDIUM = 'medium';
    case LOW = 'low';

    public function getLabel(): string
    {
        return __(sprintf('processing_record.priority_%s', $this->value));
    }
}
