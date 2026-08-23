<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileDevice extends Model
{
    protected $fillable=['company_id','client_app_account_id','user_id','push_token','platform','active','last_seen_at'];
    protected $hidden=['push_token'];
    protected function casts(): array { return ['active'=>'boolean','last_seen_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
