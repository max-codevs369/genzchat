<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('wirechat_participants', 'conversation_delivered_at')) {
            Schema::table('wirechat_participants', function (Blueprint $table) {
                $table->timestamp('conversation_delivered_at')->nullable()->after('conversation_read_at');
            });
        }

        if (! Schema::hasColumn('wirechat_attachments', 'meta')) {
            Schema::table('wirechat_attachments', function (Blueprint $table) {
                $table->json('meta')->nullable()->after('original_name');
            });
        }
    }

    public function down(): void
    {
        Schema::table('wirechat_participants', fn (Blueprint $table) => $table->dropColumn('conversation_delivered_at'));
        Schema::table('wirechat_attachments', fn (Blueprint $table) => $table->dropColumn('meta'));
    }
};
