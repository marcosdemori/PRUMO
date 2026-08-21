<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasInvoice extends Model
{
    protected $fillable=['company_id','status','amount','due_date','paid_at'];
    protected $casts=['due_date'=>'date','paid_at'=>'datetime'];
}
