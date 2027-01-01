<?php

namespace Modules\Discuss\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelEvent extends Model
{
    protected $table = 'discuss_channel_events';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['before' => 'array', 'after' => 'array', 'created_at' => 'datetime'];
}
