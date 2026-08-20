<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientPhoto extends Model
{
    protected $fillable = ['company_id', 'client_id', 'disk', 'path', 'caption', 'taken_at', 'uploaded_by_user_id'];
    protected function casts(): array { return ['taken_at' => 'date']; }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function uploadedBy(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by_user_id'); }
}
