<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_posts', function (Blueprint $table): void {
            $table->longText('body')->change();
        });

        Schema::table('mailbox_messages', function (Blueprint $table): void {
            $table->longText('body')->change();
        });

        Schema::table('contact_message_replies', function (Blueprint $table): void {
            $table->longText('body')->change();
        });

        $this->convertPlainBodies('website_posts');
        $this->convertPlainBodies('mailbox_messages');
        $this->convertPlainBodies('contact_message_replies');
    }

    public function down(): void
    {
        Schema::table('website_posts', function (Blueprint $table): void {
            $table->text('body')->change();
        });

        Schema::table('mailbox_messages', function (Blueprint $table): void {
            $table->text('body')->change();
        });

        Schema::table('contact_message_replies', function (Blueprint $table): void {
            $table->text('body')->change();
        });
    }

    private function convertPlainBodies(string $table): void
    {
        DB::table($table)->orderBy('id')->each(function (object $row) use ($table): void {
            $body = (string) $row->body;
            if ($body === '' || preg_match('/<[a-z][\s\S]*>/i', $body)) {
                return;
            }

            $paragraphs = preg_split("/\R{2,}/", $body) ?: [$body];
            $html = collect($paragraphs)
                ->map(fn (string $paragraph): string => '<p>'.nl2br(e(trim($paragraph)), false).'</p>')
                ->implode('');

            DB::table($table)->where('id', $row->id)->update(['body' => $html]);
        });
    }
};
