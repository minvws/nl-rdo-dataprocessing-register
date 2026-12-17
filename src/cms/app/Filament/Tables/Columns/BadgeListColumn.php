<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\TextColumn;

class BadgeListColumn extends TextColumn
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->badge()
            ->limit(25)
            ->listWithLineBreaks()
            ->limitList(2)
            ->expandableLimitedList()
            ->toggleable(isToggledHiddenByDefault: true);
    }
}
