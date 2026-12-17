<?php

declare(strict_types=1);

namespace App\Models;

use App\Collections\Avg\AvgProcessorProcessingRecordCollection;
use App\Collections\Avg\AvgResponsibleProcessingRecordCollection;
use App\Collections\DepartmentCollection;
use App\Collections\Wpg\WpgProcessingRecordCollection;
use App\Models\Avg\AvgProcessorProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\Wpg\WpgProcessingRecord;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read AvgResponsibleProcessingRecordCollection $avgResponsibleProcessingRecords
 * @property-read AvgProcessorProcessingRecordCollection $avgProcessorProcessingRecords
 * @property-read WpgProcessingRecordCollection $wpgProcessingRecords
 */
class Department extends LookupListModel
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    protected static string $collectionClass = DepartmentCollection::class;
    protected $table = 'departments';

    /**
     * @return HasMany<AvgResponsibleProcessingRecord, $this>
     */
    public function avgResponsibleProcessingRecords(): HasMany
    {
        return $this->hasMany(AvgResponsibleProcessingRecord::class);
    }

    /**
     * @return HasMany<AvgProcessorProcessingRecord, $this>
     */
    public function avgProcessorProcessingRecords(): HasMany
    {
        return $this->hasMany(AvgProcessorProcessingRecord::class);
    }

    /**
     * @return HasMany<WpgProcessingRecord, $this>
     */
    public function wpgProcessingRecords(): HasMany
    {
        return $this->hasMany(WpgProcessingRecord::class);
    }
}
