<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class ServicePackage extends Model { protected $fillable=['company_id','name','description','price','validity_days','active']; protected function casts():array{return ['price'=>'decimal:2','active'=>'boolean'];} public function items():HasMany{return $this->hasMany(ServicePackageItem::class,'package_id');} }
