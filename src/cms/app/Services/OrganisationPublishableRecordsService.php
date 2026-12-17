<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Contracts\Publishable;
use App\Models\Organisation;
use Illuminate\Support\Collection;

class OrganisationPublishableRecordsService
{
    /**
     * @return Collection<int, Publishable>
     */
    public function getPublishableRecords(Organisation $organisation): Collection
    {
        /** @var Collection<int, Publishable> $publishables */
        $publishables = new Collection();

        // add all publishable record-types
        $publishables = $publishables->merge($organisation->avgResponsibleProcessingRecords);

        // filter non-publishable records
        return $publishables->filter(static function (Publishable $publishable): bool {
            return $publishable->shouldBePublished() && $publishable->hasPublishableSnapshot();
        });
    }
}
