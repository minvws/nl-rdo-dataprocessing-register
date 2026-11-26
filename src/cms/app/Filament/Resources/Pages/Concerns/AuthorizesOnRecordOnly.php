<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Concerns;

/**
 * Lets a view page depend on the record check of the page, not on access to the resource overview.
 */
trait AuthorizesOnRecordOnly
{
    final public static function authorizeResourceAccess(): void
    {
    }

    final public function getBreadcrumbs(): array
    {
        return static::getResource()::canAccess() ? parent::getBreadcrumbs() : [];
    }
}
