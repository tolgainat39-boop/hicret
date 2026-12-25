<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recovery_codes', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('digest', 64)->primary();
        });
        Schema::table('settings', function (Blueprint $table) {
            $table->string('measurement')->nullable();
            $table->text('navigation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $t) => $t->dropColumn(['measurement', 'navigation']));
        Schema::dropIfExists('recovery_codes');
    }
};
