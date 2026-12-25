<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backups', function (Blueprint $t) {
            $t->char('manifest', 64)->nullable();
            $t->string('restore_state')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('backups', fn (Blueprint $t) => $t->dropColumn(['manifest', 'restore_state']));
    }
};
