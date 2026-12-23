<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExerciseQuestion extends Model
{
    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_SHORT_ANSWER = 'short_answer';
    public const TYPE_ESSAY = 'essay';

    public const TYPES = [
        self::TYPE_MULTIPLE_CHOICE => 'Trắc nghiệm',
        self::TYPE_TRUE_FALSE => 'Đúng / Sai',
        self::TYPE_SHORT_ANSWER => 'Trả lời ngắn',
        self::TYPE_ESSAY => 'Tự luận (không chấm)',
    ];

    protected $fillable = [
        'exercise_id',
        'position',
        'type',
        'content',
        'image',
        'options',
        'correct_answer',
        'explanation',
        'points',
    ];

    protected $casts = [
        'options' => 'array',
        'points' => 'float',
    ];

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }

    /** Hình minh hoạ chỉ tải qua route riêng, không nhúng vào JSON/danh sách. */
    protected $hidden = ['image'];

    public const MAX_IMAGE_LENGTH = 1500000; // ~1.1MB ảnh sau khi mã hoá base64

    /**
     * Kiểm tra data URL là ảnh thật (JPEG/PNG/WEBP) và không quá lớn.
     */
    public static function isValidImageDataUrl(?string $value): bool
    {
        if ($value === null || strlen($value) > self::MAX_IMAGE_LENGTH) {
            return false;
        }
        if (!preg_match('/^data:image\/(jpeg|png|webp);base64,/', $value, $m)) {
            return false;
        }
        $bytes = base64_decode(substr($value, strlen($m[0])), true);
        $info = $bytes !== false ? @getimagesizefromstring($bytes) : false;

        return $info !== false && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
    }

    public function hasImage(): bool
    {
        return !empty($this->image);
    }

    /**
     * Tách data URL thành [mime, bytes] để trả về như file ảnh.
     *
     * @return array{0: string, 1: string}|null
     */
    public function imageBinary(): ?array
    {
        if (!$this->hasImage() || !preg_match('/^data:(image\/(?:jpeg|png|webp));base64,/', $this->image, $m)) {
            return null;
        }
        $bytes = base64_decode(substr($this->image, strlen($m[0])), true);

        return $bytes === false ? null : [$m[1], $bytes];
    }

    public function isGradable(): bool
    {
        return $this->type !== self::TYPE_ESSAY;
    }
}
