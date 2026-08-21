<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasPaymentWebhook extends Model
{
    protected $fillable=['gateway','event_id','event_type','resource_id','status','payload','error','processed_at'];
    protected $casts=['payload'=>'array','processed_at'=>'datetime'];
}
