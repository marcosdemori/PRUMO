<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasNotification extends Model
{
    protected $fillable=['company_id','user_id','type','subject','message','status','sent_at','error','metadata'];
    protected $casts=['sent_at'=>'datetime','metadata'=>'array'];

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
