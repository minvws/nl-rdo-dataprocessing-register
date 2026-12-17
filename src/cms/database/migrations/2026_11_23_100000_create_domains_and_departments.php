<?php

declare(strict_types=1);

use App\Services\SqlExport\IndexNameTruncater;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = [
        'domains',
        'departments',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::create($table, static function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('organisation_id')
                    ->constrained('organisations', indexName: IndexNameTruncater::foreignKey($table->getTable(), 'organisations', 'id'))
                    ->cascadeOnDelete();
                $table->text('name')->index();
                $table->boolean('enabled')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::drop($table);
        }
    }
};
