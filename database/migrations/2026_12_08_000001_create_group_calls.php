<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gz_group_calls')) {
            Schema::create('gz_group_calls', function (Blueprint $table) {
                $table->id();
                $table->char('conversation_id', 36)->index();
                $table->foreignId('starter_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('video')->default(false);
                $table->string('status', 12)->default('active');
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
                $table->index(['conversation_id', 'status']);
            });
        }

        if (! Schema::hasTable('gz_group_call_members')) {
            Schema::create('gz_group_call_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('call_id')->constrained('gz_group_calls')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('status', 12)->default('ringing');
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('seen_at')->nullable();
                $table->timestamps();
                $table->unique(['call_id', 'user_id']);
                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gz_group_call_members');
        Schema::dropIfExists('gz_group_calls');
    }
};
