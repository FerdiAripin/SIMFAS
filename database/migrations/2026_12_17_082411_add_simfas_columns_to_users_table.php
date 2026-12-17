<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('nip_nik', 30)->nullable()->after('phone');
            $table->string('unit')->nullable()->after('nip_nik');
            $table->boolean('is_active')->default(true)->after('unit');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'nip_nik', 'unit', 'is_active']);
        });
    }
};
