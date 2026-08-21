<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasNotification extends Model { protected $fillable=['company_id','user_id','type','subject','message','status','sent_at','error','metadata']; protected $casts=['sent_at'=>'datetime','metadata'=>'array']; }
