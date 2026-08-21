<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasCoupon extends Model { protected $guarded=[]; protected $casts=['active'=>'boolean','expires_at'=>'datetime'];}
