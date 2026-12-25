<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->string('status', 20)->default('active')->after('password');
            $table->string('preferred_language', 10)->default('en')->after('status');
            $table->timestamp('last_login_at')->nullable()->after('preferred_language');
            $table->boolean('must_change_password')->default(false)->after('last_login_at');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            $table->timestamp('deactivated_at')->nullable()->after('password_changed_at');
            $table->string('deactivated_reason', 255)->nullable()->after('deactivated_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'phone',
                'status',
                'preferred_language',
                'last_login_at',
                'must_change_password',
                'password_changed_at',
                'deactivated_at',
                'deactivated_reason',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
