<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Meeting extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'meeting_id',
        'topic',
        'agenda',
        'type',
        'start_time',
        'duration',
        'timezone',
        'password',
        'start_url',
        'join_url',
        'settings',
        'status',
        'created_by',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'settings' => 'array',
        'duration' => 'integer',
        'type' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
