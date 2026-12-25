<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_inbound_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mother_id')->nullable()->constrained('mothers')->restrictOnDelete();
            $table->text('phone');
            $table->char('phone_hash', 64)->index();
            $table->text('body');
            $table->boolean('is_stop')->default(false);
            $table->dateTime('received_at');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_inbound_messages');
    }
};
