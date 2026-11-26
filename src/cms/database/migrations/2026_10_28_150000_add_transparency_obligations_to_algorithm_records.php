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
            $table->boolean('risk_transparency_obligations')->nullable();
            $table->text('risk_transparency_obligations_explanation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('algorithm_records', static function (Blueprint $table): void {
            $table->dropColumn([
                'risk_transparency_obligations',
                'risk_transparency_obligations_explanation',
            ]);
        });
    }
};
