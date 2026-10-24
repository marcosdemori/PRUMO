<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppConversation extends Model
{
    protected $table = 'whatsapp_conversations';
    protected $fillable = ['company_id', 'client_id', 'phone', 'state', 'context', 'last_inbound_id', 'last_response', 'last_inbound_at', 'last_outbound_at', 'expires_at'];
    protected function casts(): array { return ['context'=>'array','last_inbound_at'=>'datetime','last_outbound_at'=>'datetime','expires_at'=>'datetime']; }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
}
