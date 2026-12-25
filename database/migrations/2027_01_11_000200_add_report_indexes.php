<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mothers', function (Blueprint $table) {
            $table->index('registration_date');
            $table->index('phone_may_be_wrong');
            $table->index('history_recorded_at');
        });

        Schema::table('pregnancies', function (Blueprint $table) {
            $table->index('gestation_weeks_at_registration');
            $table->index('created_at');
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->index('place_type');
            $table->index('attendant_type');
            $table->index('recorded_late');
        });

        Schema::table('schedule_items', function (Blueprint $table) {
            $table->index('completed_late');
            $table->index('event_type');
            $table->index('window_end');
            $table->index(['event_type', 'status']);
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->index('recorded_late');
            $table->index('visit_type');
        });

        Schema::table('babies', function (Blueprint $table) {
            $table->index('birth_date');
            $table->index('birth_outcome');
        });

        Schema::table('sms_messages', function (Blueprint $table) {
            $table->index('created_at');
            $table->index('language_code');
        });
    }

    public function down(): void
    {
        Schema::table('mothers', function (Blueprint $table) {
            $table->dropIndex(['registration_date']);
            $table->dropIndex(['phone_may_be_wrong']);
            $table->dropIndex(['history_recorded_at']);
        });

        Schema::table('pregnancies', function (Blueprint $table) {
            $table->dropIndex(['gestation_weeks_at_registration']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropIndex(['place_type']);
            $table->dropIndex(['attendant_type']);
            $table->dropIndex(['recorded_late']);
        });

        Schema::table('schedule_items', function (Blueprint $table) {
            $table->dropIndex(['completed_late']);
            $table->dropIndex(['event_type']);
            $table->dropIndex(['window_end']);
            $table->dropIndex(['event_type', 'status']);
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->dropIndex(['recorded_late']);
            $table->dropIndex(['visit_type']);
        });

        Schema::table('babies', function (Blueprint $table) {
            $table->dropIndex(['birth_date']);
            $table->dropIndex(['birth_outcome']);
        });

        Schema::table('sms_messages', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['language_code']);
        });
    }
};
