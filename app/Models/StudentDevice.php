<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentDevice extends Model
{
    public $timestamps = false;

    /** Thiết bị xuất hiện lần đầu trong khoảng này được coi là "máy mới". */
    public const NEW_DEVICE_HOURS = 24;

    protected $fillable = [
        'student_id',
        'device_hash',
        'user_agent',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
