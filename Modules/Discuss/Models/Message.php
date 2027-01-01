<?php

namespace Modules\Discuss\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $table = 'discuss_messages';
    protected $guarded = [];
    protected $casts = ['channel_id' => 'integer', 'sender_id' => 'integer', 'thread_root_id' => 'integer',
        'reply_to_id' => 'integer', 'version' => 'integer', 'edited_at' => 'datetime', 'recalled_at' => 'datetime'];
}
