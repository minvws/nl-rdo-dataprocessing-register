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
            $table->boolean('risk_high_risk_ai_system')->nullable();
            $table->text('risk_high_risk_ai_system_explanation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('algorithm_records', static function (Blueprint $table): void {
            $table->dropColumn([
                'risk_high_risk_ai_system',
                'risk_high_risk_ai_system_explanation',
            ]);
        });
    }
};
