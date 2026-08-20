<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Referral extends Model { protected $fillable=['company_id','referrer_client_id','referred_client_id','code','status','rewarded_order_id','rewarded_at']; public function referrer():BelongsTo{return $this->belongsTo(Client::class,'referrer_client_id');} public function referred():BelongsTo{return $this->belongsTo(Client::class,'referred_client_id');} protected function casts():array{return ['rewarded_at'=>'datetime'];} }
