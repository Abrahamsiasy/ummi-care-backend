<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mothers', function (Blueprint $table) {
            $table->boolean('phone_may_be_wrong')->default(false)->after('phone_hash');
        });

        Schema::table('medications', function (Blueprint $table) {
            $table->foreignId('source_visit_id')->nullable()->after('notes')->constrained('visits')->restrictOnDelete();
        });

        Schema::table('complications', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->after('outcome')->constrained('visits')->restrictOnDelete();
            $table->foreignId('referral_id')->nullable()->after('visit_id')->constrained('referrals')->restrictOnDelete();
        });

        Schema::table('vaccinations', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->after('schedule_item_id')->constrained('visits')->restrictOnDelete();
        });

        Schema::table('growth_measurements', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->after('notes')->constrained('visits')->restrictOnDelete();
        });

        Schema::table('illnesses', function (Blueprint $table) {
            $table->foreignId('visit_id')->nullable()->after('resolved_date')->constrained('visits')->restrictOnDelete();
            $table->foreignId('referral_id')->nullable()->after('visit_id')->constrained('referrals')->restrictOnDelete();
        });

        Schema::table('schedule_items', function (Blueprint $table) {
            $table->foreignId('completed_visit_id')->nullable()->after('completed_by')->constrained('visits')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schedule_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_visit_id');
        });
        Schema::table('illnesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referral_id');
            $table->dropConstrainedForeignId('visit_id');
        });
        Schema::table('growth_measurements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_id');
        });
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visit_id');
        });
        Schema::table('complications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referral_id');
            $table->dropConstrainedForeignId('visit_id');
        });
        Schema::table('medications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_visit_id');
        });
        Schema::table('mothers', function (Blueprint $table) {
            $table->dropColumn('phone_may_be_wrong');
        });
    }
};
