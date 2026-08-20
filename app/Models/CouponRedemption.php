<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CouponRedemption extends Model { protected $fillable=['company_id','coupon_id','client_id','order_id','discount_amount','redeemed_at']; protected function casts():array{return ['discount_amount'=>'decimal:2','redeemed_at'=>'datetime'];} }
