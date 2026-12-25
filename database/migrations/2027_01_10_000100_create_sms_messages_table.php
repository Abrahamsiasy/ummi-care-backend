<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->foreignId('baby_id')->nullable()->constrained('babies')->restrictOnDelete();
            $table->string('recipient_type', 20);
            $table->text('phone');
            $table->string('language_code', 10);
            $table->string('message_type', 40);
            $table->foreignId('message_template_id')->nullable()->constrained('message_templates')->restrictOnDelete();
            $table->foreignId('weekly_tip_id')->nullable()->constrained('weekly_tips')->restrictOnDelete();
            $table->foreignId('schedule_item_id')->nullable()->constrained('schedule_items')->restrictOnDelete();
            $table->string('dedupe_key', 150)->unique();
            $table->text('body');
            $table->unsignedTinyInteger('parts_count');
            $table->dateTime('scheduled_for');
            $table->string('status', 20);
            $table->string('skip_reason', 50)->nullable();
            $table->string('provider_message_id', 100)->nullable()->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('last_error', 255)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->decimal('cost', 10, 4)->nullable();
            $table->char('currency', 3)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'scheduled_for']);
            $table->index(['mother_id', 'created_at']);
            $table->index('message_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
    }
};
