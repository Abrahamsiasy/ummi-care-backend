<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_items', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('mother_id')->constrained('mothers')->restrictOnDelete();
            $table->foreignId('pregnancy_id')->nullable()->constrained('pregnancies')->restrictOnDelete();
            $table->foreignId('baby_id')->nullable()->constrained('babies')->restrictOnDelete();
            $table->string('applies_to', 30);
            $table->foreignId('schedule_template_id')->nullable()->constrained('schedule_templates')->restrictOnDelete();
            $table->foreignId('schedule_template_item_id')->nullable()->constrained('schedule_template_items')->restrictOnDelete();
            $table->string('event_type', 30);
            $table->string('label', 150);
            $table->foreignId('vaccine_id')->nullable()->constrained('vaccines')->restrictOnDelete();
            $table->unsignedTinyInteger('dose_number')->nullable();
            $table->string('condition', 30);
            $table->boolean('send_reminder')->default(true);
            $table->date('anchor_date');
            $table->date('due_date');
            $table->date('window_start');
            $table->date('window_end');
            $table->date('original_due_date')->nullable();
            $table->string('reschedule_reason', 255)->nullable();
            $table->boolean('is_manual')->default(false);
            $table->string('status', 20);
            $table->dateTime('status_changed_at');
            $table->string('completed_by', 20)->nullable();
            // completed_visit_id is added in module 7.
            $table->foreignId('completed_vaccination_id')->nullable()->constrained('vaccinations')->restrictOnDelete();
            $table->date('completed_on')->nullable();
            $table->boolean('completed_late')->default(false);
            $table->date('missed_on')->nullable();
            $table->string('cancel_reason', 40)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'window_start']);
            $table->index(['status', 'window_end']);
            $table->index('mother_id');
            $table->index('baby_id');
            $table->index('pregnancy_id');
            $table->index('due_date');
            $table->index(['subject_type', 'subject_id']);
        });

        $driver = Schema::getConnection()->getDriverName();
        $expression = $driver === 'sqlite'
            ? "CASE WHEN status != 'cancelled' AND schedule_template_item_id IS NOT NULL THEN subject_type || ':' || subject_id || ':' || schedule_template_item_id ELSE NULL END"
            : "CASE WHEN status != 'cancelled' AND schedule_template_item_id IS NOT NULL THEN CONCAT(subject_type, ':', subject_id, ':', schedule_template_item_id) ELSE NULL END";

        Schema::table('schedule_items', function (Blueprint $table) use ($expression) {
            $table->string('open_key', 120)->nullable()->storedAs($expression);
            $table->unique('open_key');
        });

        Schema::table('vaccinations', function (Blueprint $table) {
            $table->foreignId('schedule_item_id')->nullable()->after('notes')->constrained('schedule_items')->nullOnDelete();
        });

        Schema::table('pregnancies', function (Blueprint $table) {
            $table->string('schedule_status', 20)->default('pending')->after('schedule_template_id');
        });

        Schema::table('babies', function (Blueprint $table) {
            $table->string('schedule_status', 20)->default('pending')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schedule_item_id');
        });
        Schema::table('pregnancies', function (Blueprint $table) {
            $table->dropColumn('schedule_status');
        });
        Schema::table('babies', function (Blueprint $table) {
            $table->dropColumn('schedule_status');
        });
        Schema::dropIfExists('schedule_items');
    }
};
