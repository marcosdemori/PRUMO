<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnterpriseAuditEvent extends Model
{
    protected $fillable = ['user_id','event','severity','context','ip_address'];

    protected $casts = ['context'=>'array'];
}
