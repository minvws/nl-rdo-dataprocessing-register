<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Components\Uuid\UuidInterface;
use App\Models\Casts\UuidCast;
use App\Models\Department;
use App\Models\Domain;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property ?UuidInterface $domain_id
 * @property ?UuidInterface $department_id
 *
 * @property-read Domain|null $domain
 * @property-read Department|null $department
 */
trait HasDomainAndDepartment
{
    final public function initializeHasDomainAndDepartment(): void
    {
        $this->mergeCasts([
            'domain_id' => UuidCast::class,
            'department_id' => UuidCast::class,
        ]);
        $this->mergeFillable(['domain_id', 'department_id']);
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    final public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    final public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
