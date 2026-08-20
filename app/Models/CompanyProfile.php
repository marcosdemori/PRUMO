<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyProfile extends Model
{
    protected $fillable = [
        'company_id','public_phone','public_whatsapp','public_email','city','state','tagline','booking_intro',
        'booking_enabled','onboarding_completed_at','onboarding_completed_by_user_id',
    ];

    protected function casts(): array
    {
        return ['booking_enabled'=>'boolean','onboarding_completed_at'=>'datetime'];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function completedBy(): BelongsTo { return $this->belongsTo(User::class, 'onboarding_completed_by_user_id'); }
}
