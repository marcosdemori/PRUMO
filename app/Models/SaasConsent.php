<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SaasConsent extends Model { protected $fillable=['company_id','user_id','type','version','accepted_at']; protected $casts=['accepted_at'=>'datetime']; }
