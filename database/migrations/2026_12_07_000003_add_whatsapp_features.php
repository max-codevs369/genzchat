<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('last_seen_at')->nullable()->after('remember_token'));
        }

        if (! Schema::hasColumn('wirechat_messages', 'edited_at')) {
            Schema::table('wirechat_messages', function (Blueprint $table) {
                $table->timestamp('edited_at')->nullable()->after('revoked_at');
                $table->boolean('forwarded')->default(false)->after('edited_at');
                $table->timestamp('pinned_at')->nullable()->after('forwarded');
                $table->string('kind', 20)->nullable()->after('type');
                $table->json('data')->nullable()->after('kind');
                $table->index(['conversation_id', 'pinned_at']);
            });
        }

        if (! Schema::hasTable('gz_reactions')) {
            Schema::create('gz_reactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('message_id')->constrained('wirechat_messages')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('emoji', 16);
                $table->timestamps();
                $table->unique(['message_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('gz_stars')) {
            Schema::create('gz_stars', function (Blueprint $table) {
                $table->id();
                $table->foreignId('message_id')->constrained('wirechat_messages')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['message_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('gz_statuses')) {
            Schema::create('gz_statuses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('type', 10);
                $table->text('body')->nullable();
                $table->string('background', 16)->nullable();
                $table->string('media_path')->nullable();
                $table->timestamp('expires_at')->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gz_status_views')) {
            Schema::create('gz_status_views', function (Blueprint $table) {
                $table->id();
                $table->foreignId('status_id')->constrained('gz_statuses')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamp('viewed_at');
                $table->unique(['status_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('gz_calls')) {
            Schema::create('gz_calls', function (Blueprint $table) {
                $table->id();
                $table->char('conversation_id', 36)->index();
                $table->foreignId('caller_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('callee_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('video')->default(false);
                $table->string('status', 12)->default('ringing');
                $table->mediumText('offer')->nullable();
                $table->mediumText('answer')->nullable();
                $table->timestamp('answered_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
                $table->index(['callee_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gz_calls');
        Schema::dropIfExists('gz_status_views');
        Schema::dropIfExists('gz_statuses');
        Schema::dropIfExists('gz_stars');
        Schema::dropIfExists('gz_reactions');

        if (Schema::hasColumn('wirechat_messages', 'edited_at')) {
            Schema::table('wirechat_messages', function (Blueprint $table) {
                $table->dropIndex(['conversation_id', 'pinned_at']);
                $table->dropColumn(['edited_at', 'forwarded', 'pinned_at', 'kind', 'data']);
            });
        }

        if (Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_seen_at'));
        }
    }
};
