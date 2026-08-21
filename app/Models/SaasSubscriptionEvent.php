<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasSubscriptionEvent extends Model { protected $fillable=['company_id','event','status','payload']; protected $casts=['payload'=>'array']; }
