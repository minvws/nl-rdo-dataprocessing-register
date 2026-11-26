<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('algorithm_records', static function (Blueprint $table): void {
            $table->boolean('type_algorithm')->nullable();
            $table->boolean('type_ai_system')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('algorithm_records', static function (Blueprint $table): void {
            $table->dropColumn([
                'type_algorithm',
                'type_ai_system',
            ]);
        });
    }
};
