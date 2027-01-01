<?php

namespace Modules\Discuss\Models;

use Illuminate\Database\Eloquent\Model;

class MessageRevision extends Model
{
    protected $table = 'discuss_message_revisions';
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['created_at' => 'datetime'];
}
