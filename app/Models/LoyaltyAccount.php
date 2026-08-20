<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class LoyaltyAccount extends Model { protected $fillable=['company_id','client_id','points_balance','lifetime_earned']; public function client():BelongsTo{return $this->belongsTo(Client::class);} public function movements():HasMany{return $this->hasMany(LoyaltyMovement::class,'client_id','client_id')->latest();} }
