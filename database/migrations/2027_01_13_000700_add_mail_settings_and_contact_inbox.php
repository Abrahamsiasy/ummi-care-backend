<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->timestamp('read_at')->nullable()->after('ip_address');
            $table->string('notify_status', 20)->default('skipped')->after('read_at');
            $table->text('notify_error')->nullable()->after('notify_status');
            $table->timestamp('notified_at')->nullable()->after('notify_error');
        });

        Schema::create('contact_message_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contact_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->string('status', 20)->default('sent');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        $now = now();

        foreach ($this->rows() as $key => $row) {
            if (DB::table('system_settings')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('system_settings')->insert([
                'key' => $key,
                'value' => json_encode($row['value']),
                'type' => $row['type'],
                'group' => 'mail',
                'description' => $row['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_message_replies');

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropColumn(['read_at', 'notify_status', 'notify_error', 'notified_at']);
        });

        DB::table('system_settings')->whereIn('key', array_keys($this->rows()))->delete();
    }

    /**
     * @return array<string, array{value: mixed, type: string, description: string}>
     */
    private function rows(): array
    {
        return [
            'mail.mailer' => ['value' => 'env', 'type' => 'string', 'description' => 'Mail transport: env uses the server file, log writes locally, smtp sends through a mail server.'],
            'mail.host' => ['value' => '', 'type' => 'string', 'description' => 'SMTP host.'],
            'mail.port' => ['value' => 587, 'type' => 'int', 'description' => 'SMTP port.'],
            'mail.username' => ['value' => '', 'type' => 'string', 'description' => 'SMTP username.'],
            'mail.password' => ['value' => '', 'type' => 'string', 'description' => 'SMTP password, stored encrypted.'],
            'mail.encryption' => ['value' => 'tls', 'type' => 'string', 'description' => 'SMTP encryption: none, tls, or ssl.'],
            'mail.from_address' => ['value' => '', 'type' => 'string', 'description' => 'From address for website mail. Empty uses the server file.'],
            'mail.from_name' => ['value' => '', 'type' => 'string', 'description' => 'From name for website mail. Empty uses the app name.'],
            'mail.notify_email' => ['value' => '', 'type' => 'string', 'description' => 'Inbox that receives Partner with us notices. Empty uses the website contact email.'],
        ];
    }
};
