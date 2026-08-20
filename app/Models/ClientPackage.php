<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ClientPackage extends Model { protected $fillable=['company_id','client_id','package_id','recurrence_sale_id','status','purchased_at','expires_at']; protected function casts():array{return ['purchased_at'=>'datetime','expires_at'=>'date'];} public function package():BelongsTo{return $this->belongsTo(ServicePackage::class,'package_id');} public function client():BelongsTo{return $this->belongsTo(Client::class);} }
