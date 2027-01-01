<?php

namespace Modules\Discuss\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $table = 'discuss_channel_members';
    protected $guarded = [];
    protected $casts = ['channel_id' => 'integer', 'user_id' => 'integer', 'joined_at' => 'datetime',
        'removed_at' => 'datetime', 'history_from_message_id' => 'integer', 'last_read_message_id' => 'integer'];
}
