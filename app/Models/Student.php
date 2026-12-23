<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class Student extends Model
{
    protected $fillable = [
        'class_id',
        'name',
        'access_code',
        'pin_hash',
        'last_login_at',
        'previous_login_at',
    ];

    protected $hidden = [
        'pin_hash',
    ];

    protected $casts = [
        'last_login_at' => 'datetime',
        'previous_login_at' => 'datetime',
    ];

    public function classModel()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function submissions()
    {
        return $this->hasMany(ExerciseSubmission::class);
    }

    public function devices()
    {
        return $this->hasMany(StudentDevice::class);
    }

    public function hasPin(): bool
    {
        return !empty($this->pin_hash);
    }

    public function setPin(string $pin): void
    {
        $this->update(['pin_hash' => Hash::make($pin)]);
    }

    public function checkPin(string $pin): bool
    {
        return $this->hasPin() && Hash::check($pin, $this->pin_hash);
    }

    /**
     * Ghi nhận đăng nhập: giữ lại thời điểm lần trước để học sinh tự phát hiện mã bị dùng trộm.
     */
    public function recordLogin(): void
    {
        $this->update([
            'previous_login_at' => $this->last_login_at,
            'last_login_at' => now(),
        ]);
    }

    /**
     * Ghi nhận thiết bị đang dùng và cho biết đó có phải "máy mới" không:
     * học sinh đã có máy khác từ trước và máy này mới xuất hiện gần đây.
     */
    public function touchDevice(string $deviceHash, ?string $userAgent): bool
    {
        $device = $this->devices()->firstOrNew(['device_hash' => $deviceHash]);
        if (!$device->exists) {
            $device->first_seen_at = now();
        }
        $device->last_seen_at = now();
        $device->user_agent = $userAgent ? mb_substr($userAgent, 0, 255) : null;
        $device->save();

        $isRecent = $device->first_seen_at->gt(now()->subHours(StudentDevice::NEW_DEVICE_HOURS));
        if (!$isRecent) {
            return false;
        }

        return $this->devices()
            ->where('device_hash', '!=', $deviceHash)
            ->where('first_seen_at', '<', $device->first_seen_at)
            ->exists();
    }

    /**
     * Sinh mã 6 chữ số chưa trùng trong lớp.
     */
    public static function generateUniqueCode(int $classId): string
    {
        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('class_id', $classId)->where('access_code', $code)->exists());

        return $code;
    }
}
