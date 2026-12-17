<?php

declare(strict_types=1);

use App\Services\SqlExport\IndexNameTruncater;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = [
        'avg_responsible_processing_records',
        'avg_processor_processing_records',
        'wpg_processing_records',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, static function (Blueprint $table): void {
                $table->foreignUuid('domain_id')
                    ->nullable()
                    ->constrained('domains', indexName: IndexNameTruncater::foreignKey($table->getTable(), 'domains', 'id'));
                $table->foreignUuid('department_id')
                    ->nullable()
                    ->constrained('departments', indexName: IndexNameTruncater::foreignKey($table->getTable(), 'departments', 'id'));
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, static function (Blueprint $table): void {
                $table->dropForeign(IndexNameTruncater::foreignKey($table->getTable(), 'domains', 'id'));
                $table->dropForeign(IndexNameTruncater::foreignKey($table->getTable(), 'departments', 'id'));
                $table->dropColumn(['domain_id', 'department_id']);
            });
        }
    }
};
