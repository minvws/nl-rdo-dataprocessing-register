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
            $table->text('impact_with_consequences_explanation')->nullable();
            $table->text('impact_more_algorithms_applied_explanation')->nullable();
            $table->text('impact_effect_on_outcome_explanation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('algorithm_records', static function (Blueprint $table): void {
            $table->dropColumn([
                'impact_with_consequences_explanation',
                'impact_more_algorithms_applied_explanation',
                'impact_effect_on_outcome_explanation',
            ]);
        });
    }
};
