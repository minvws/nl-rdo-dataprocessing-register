<?php

declare(strict_types=1);

namespace App\Collections;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends Collection<array-key, Department>
 */
class DepartmentCollection extends Collection
{
}
