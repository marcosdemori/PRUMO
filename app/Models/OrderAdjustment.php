<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderAdjustment extends Model { protected $fillable=['company_id','order_id','type','amount','description','coupon_id','client_package_id','client_membership_id','loyalty_points']; protected function casts():array{return ['amount'=>'decimal:2'];} }
