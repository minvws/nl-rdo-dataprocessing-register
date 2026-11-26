<?php

declare(strict_types=1);

namespace App\Filament\Tables;

use Filament\Tables\Filters\SelectFilter;

use function __;

class ContactPersonFilter extends SelectFilter
{
    public static function make(?string $name = null): static
    {
        $name ??= 'contactPerson';

        return parent::make($name)
            ->label(__('contact_person.model_plural'))
            ->relationship('contactPersons', 'name', UsedRelationshipOptions::getAsClosure('contactPersons', $name))
            ->searchable()
            ->multiple();
    }
}
