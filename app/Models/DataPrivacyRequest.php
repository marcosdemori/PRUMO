<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPrivacyRequest extends Model
{
    protected $fillable = ['company_id','client_id','requested_by_user_id','type','status','notes','completed_at'];
    protected function casts(): array { return ['completed_at'=>'datetime']; }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function requestedBy(): BelongsTo { return $this->belongsTo(User::class, 'requested_by_user_id'); }
}
