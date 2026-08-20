<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class LoyaltyMovement extends Model { public function client():BelongsTo{return $this->belongsTo(Client::class);} protected $fillable=['company_id','client_id','order_id','points','balance_after','type','reason','created_by_user_id']; }
