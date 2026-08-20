<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientPreference extends Model
{
    protected $fillable = [
        'company_id', 'client_id', 'preferred_professional_id', 'return_cycle_days_override',
        'haircut_style', 'sides_style', 'top_style', 'beard_style', 'finish_style',
        'product_preferences', 'service_notes',
    ];

    protected function casts(): array
    {
        return ['return_cycle_days_override' => 'integer'];
    }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function preferredProfessional(): BelongsTo { return $this->belongsTo(Professional::class, 'preferred_professional_id'); }
}
