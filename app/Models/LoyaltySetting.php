<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LoyaltySetting extends Model { protected $fillable=['company_id','enabled','points_per_currency','currency_per_point','minimum_redeem_points','referrer_reward_points','referred_reward_points']; protected function casts():array{return ['enabled'=>'boolean','points_per_currency'=>'decimal:2','currency_per_point'=>'decimal:4'];} }
