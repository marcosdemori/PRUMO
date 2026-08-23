<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SaasInvoice extends Model
{
    protected $fillable=['company_id','status','amount','due_date','paid_at'];
    protected $casts=['due_date'=>'date','paid_at'=>'datetime'];
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}
