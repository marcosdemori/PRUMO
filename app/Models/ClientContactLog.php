<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientContactLog extends Model
{
    protected $fillable = ['company_id', 'client_id', 'channel', 'direction', 'subject', 'notes', 'contacted_at', 'created_by_user_id'];
    protected function casts(): array { return ['contacted_at' => 'datetime']; }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
