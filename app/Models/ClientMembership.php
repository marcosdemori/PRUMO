<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ClientMembership extends Model { protected $fillable=['company_id','client_id','membership_plan_id','recurrence_sale_id','status','started_at','current_period_start','current_period_end','auto_renew']; protected function casts():array{return ['started_at'=>'date','current_period_start'=>'date','current_period_end'=>'date','auto_renew'=>'boolean'];} public function plan():BelongsTo{return $this->belongsTo(MembershipPlan::class,'membership_plan_id');} public function client():BelongsTo{return $this->belongsTo(Client::class);} }
