<?php

declare(strict_types=1);

namespace App\Filament\Resources\OrganisationSnapshotApprovalResource\Pages;

use App\Filament\Resources\OrganisationSnapshotApprovalResource;
use App\Filament\Resources\Pages\Concerns\PersistsFiltersInSession;
use Filament\Resources\Pages\ListRecords;

class ListOrganisationSnapshotApprovalItems extends ListRecords
{
    use PersistsFiltersInSession;

    protected static string $resource = OrganisationSnapshotApprovalResource::class;
}
