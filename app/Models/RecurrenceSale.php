<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RecurrenceSale extends Model { protected $fillable=['company_id','branch_id','client_id','sale_type','amount','payment_method','cash_register_id','paid_at','sold_by_user_id']; protected function casts():array{return ['amount'=>'decimal:2','paid_at'=>'datetime'];} }
