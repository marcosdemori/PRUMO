<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ServicePackageItem extends Model { protected $fillable=['package_id','service_id','quantity']; public function service():BelongsTo{return $this->belongsTo(Service::class);} }
