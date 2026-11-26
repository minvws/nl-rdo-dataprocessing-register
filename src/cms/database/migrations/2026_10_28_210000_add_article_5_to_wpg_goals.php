<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wpg_goals', static function (Blueprint $table): void {
            $table->boolean('article_5')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('wpg_goals', static function (Blueprint $table): void {
            $table->dropColumn('article_5');
        });
    }
};
