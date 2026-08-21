<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SupportTicket extends Model
{
    protected $fillable=['company_id','user_id','subject','status','priority'];
}
