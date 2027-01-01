<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** DSC-MF-01/02. Không ENUM, không xóa dây chuyền (giữ lịch sử theo G0-02). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discuss_channels', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->text('purpose');
            $t->string('type', 30);
            $t->string('privacy', 20);
            $t->foreignId('owner_id')->constrained('users', 'id', 'dsc_channel_owner_fk')->noActionOnDelete();
            $t->string('status', 20)->default('active');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index('owner_id', 'dsc_channel_owner_idx');
            $t->index(['status', 'privacy'], 'dsc_channel_status_idx');
        });
        Schema::create('discuss_channel_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('channel_id')->constrained('discuss_channels', 'id', 'dsc_member_channel_fk')->noActionOnDelete();
            $t->foreignId('user_id')->constrained('users', 'id', 'dsc_member_user_fk')->noActionOnDelete();
            $t->string('role', 20);
            $t->timestamp('joined_at');
            $t->timestamp('removed_at')->nullable();
            // Thành viên quay lại chỉ đọc được tin có id lớn hơn mốc này (G0-02).
            $t->unsignedBigInteger('history_from_message_id')->nullable();
            $t->unsignedBigInteger('last_read_message_id')->nullable();
            $t->timestamps();
            $t->unique(['channel_id', 'user_id'], 'dsc_member_unique');
            $t->index(['user_id', 'removed_at'], 'dsc_member_user_idx');
        });
        Schema::create('discuss_channel_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('channel_id')->constrained('discuss_channels', 'id', 'dsc_event_channel_fk')->noActionOnDelete();
            $t->foreignId('actor_id')->constrained('users', 'id', 'dsc_event_actor_fk')->noActionOnDelete();
            $t->unsignedBigInteger('target_user_id')->nullable();
            $t->string('action', 40);
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->string('reason', 500)->nullable();
            $t->timestamp('created_at');
            $t->index(['channel_id', 'id'], 'dsc_event_channel_idx');
        });
        Schema::create('discuss_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('channel_id')->constrained('discuss_channels', 'id', 'dsc_msg_channel_fk')->noActionOnDelete();
            $t->foreignId('sender_id')->constrained('users', 'id', 'dsc_msg_sender_fk')->noActionOnDelete();
            $t->unsignedBigInteger('thread_root_id')->nullable();
            $t->unsignedBigInteger('reply_to_id')->nullable();
            $t->text('body');
            $t->string('request_key', 36);
            $t->string('request_hash', 64);
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('edited_at')->nullable();
            $t->timestamp('recalled_at')->nullable();
            $t->timestamps();
            $t->unique(['sender_id', 'request_key'], 'dsc_msg_request_unique');
            $t->index(['channel_id', 'id'], 'dsc_msg_channel_idx');
            $t->index(['thread_root_id', 'id'], 'dsc_msg_thread_idx');
        });
        Schema::create('discuss_message_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained('discuss_messages', 'id', 'dsc_rev_msg_fk')->noActionOnDelete();
            $t->unsignedInteger('version');
            $t->text('body');
            $t->foreignId('actor_id')->constrained('users', 'id', 'dsc_rev_actor_fk')->noActionOnDelete();
            $t->string('action', 20);
            $t->timestamp('created_at');
            $t->unique(['message_id', 'version'], 'dsc_rev_version_unique');
        });
    }

    // Xóa bảng làm mất dữ liệu: sao lưu trước khi rollback.
    public function down(): void
    {
        foreach (['discuss_message_revisions', 'discuss_messages', 'discuss_channel_events',
            'discuss_channel_members', 'discuss_channels'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
