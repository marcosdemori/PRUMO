<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformAuditLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['platform_admin_id', 'company_id', 'action', 'entity_type', 'entity_id', 'metadata', 'ip_address', 'created_at'];
    protected function casts(): array { return ['metadata' => 'array', 'created_at' => 'datetime']; }
    public function admin(): BelongsTo { return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id'); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
