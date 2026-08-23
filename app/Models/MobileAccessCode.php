<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobileAccessCode extends Model
{
    protected $fillable=['subject_type','subject_id','purpose','code_hash','attempts','expires_at'];
    protected $hidden=['code_hash'];
    protected function casts(): array { return ['expires_at'=>'datetime']; }
}
