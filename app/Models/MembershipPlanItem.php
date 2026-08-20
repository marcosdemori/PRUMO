<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MembershipPlanItem extends Model { protected $fillable=['membership_plan_id','service_id','quantity_per_cycle']; public function service():BelongsTo{return $this->belongsTo(Service::class);} }
