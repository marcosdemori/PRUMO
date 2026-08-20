<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BenefitUsage extends Model { protected $fillable=['company_id','order_id','service_id','client_package_id','client_membership_id','quantity']; }
