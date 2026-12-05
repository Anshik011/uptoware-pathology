<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DbBackup extends Model
{
    protected $fillable = [
        'filename',
        'size_bytes',
        'driver',
        'offserver_status',
        'offserver_target',
        'checksum_sha256',
        'created_by',
    ];
}
