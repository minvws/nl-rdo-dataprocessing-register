<?php

declare(strict_types=1);

namespace App\Collections;

use App\Models\Domain;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends Collection<array-key, Domain>
 */
class DomainCollection extends Collection
{
}
