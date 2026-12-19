<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('borrower_name');
            $table->text('purpose');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('status', 20)->default('pending');
            $table->string('qr_token', 64)->nullable()->unique();
            $table->string('booking_pass_path')->nullable();
            $table->timestamps();

            $table->index(['start_at', 'end_at']);
        });

        Schema::create('booking_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['room_id', 'status']);
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['inventory_item_id', 'status']);
        });

        Schema::create('booking_approvals', function (Blueprint $table) {
            $table->id();
            $table->morphs('approvable');
            $table->string('step', 20);
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_approvals');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('booking_rooms');
        Schema::dropIfExists('bookings');
    }
};
