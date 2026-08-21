<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupRestoreRun extends Model
{
    protected $fillable = ['type','status','checksum','details'];
}
