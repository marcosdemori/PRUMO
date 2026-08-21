<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasOperationAlert extends Model
{
    protected $fillable = ['company_id','type','severity','message','resolved_at','metadata'];
    protected $casts = ['resolved_at'=>'datetime','metadata'=>'array'];
}
