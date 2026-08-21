<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasBillingEvent extends Model
{
    protected $fillable=['company_id','type','amount','status','reference','metadata','occurred_at'];
    protected $casts=['metadata'=>'array','occurred_at'=>'datetime','amount'=>'decimal:2'];
    public function company(){ return $this->belongsTo(Company::class); }
}
