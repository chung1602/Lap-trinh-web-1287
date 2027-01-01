<?php

namespace Modules\Discuss\Models;

use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    protected $table = 'discuss_channels';
    protected $guarded = [];
    protected $casts = ['owner_id' => 'integer', 'version' => 'integer'];
}
