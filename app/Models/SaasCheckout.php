<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasCheckout extends Model
{
    protected $fillable=['company_id','saas_plan_id','status','gateway','external_id','amount','paid_at','metadata'];
    protected $casts=['metadata'=>'array','paid_at'=>'datetime','amount'=>'decimal:2'];
}
