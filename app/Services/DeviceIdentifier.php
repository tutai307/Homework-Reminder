<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Nhận diện trình duyệt bằng một cookie ngẫu nhiên lâu dài.
 * Không định danh con người: chỉ giúp giáo viên thấy nhiều học sinh nộp từ cùng một máy.
 */
class DeviceIdentifier
{
    public const COOKIE = 'hr_device';
    private const LIFETIME_MINUTES = 60 * 24 * 365 * 2;

    /**
     * Trả về SHA-256 của mã thiết bị; tạo cookie mới nếu trình duyệt chưa có.
     */
    public function hash(Request $request): string
    {
        if ($cached = $request->attributes->get('device_hash')) {
            return $cached;
        }

        $id = (string) $request->cookie(self::COOKIE);
        if (!preg_match('/^[A-Za-z0-9]{20,64}$/', $id)) {
            $id = Str::random(40);
            Cookie::queue(Cookie::make(self::COOKIE, $id, self::LIFETIME_MINUTES, null, null, null, true, false, 'lax'));
        }

        $hash = hash('sha256', $id);
        $request->attributes->set('device_hash', $hash);

        return $hash;
    }
}
