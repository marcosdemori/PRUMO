<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class MembershipPlan extends Model { protected $fillable=['company_id','name','description','price','cycle_days','active']; protected function casts():array{return ['price'=>'decimal:2','active'=>'boolean'];} public function items():HasMany{return $this->hasMany(MembershipPlanItem::class);} }
