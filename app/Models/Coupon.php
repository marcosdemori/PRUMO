<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Coupon extends Model { protected $fillable=['company_id','code','name','discount_type','discount_value','minimum_order_value','maximum_discount','starts_at','ends_at','max_redemptions','max_per_client','active']; protected function casts():array{return ['discount_value'=>'decimal:2','minimum_order_value'=>'decimal:2','maximum_discount'=>'decimal:2','starts_at'=>'datetime','ends_at'=>'datetime','active'=>'boolean'];} }
