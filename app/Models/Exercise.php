<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Bản nháp',
        self::STATUS_PUBLISHED => 'Đang mở',
        self::STATUS_CLOSED => 'Đã đóng',
    ];

    protected $fillable = [
        'class_id',
        'subject_id',
        'title',
        'instructions',
        'due_date',
        'status',
        'created_by',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function classModel()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions()
    {
        return $this->hasMany(ExerciseQuestion::class)->orderBy('position');
    }

    public function submissions()
    {
        return $this->hasMany(ExerciseSubmission::class);
    }

    /**
     * Bài đang mở và chưa quá hạn: học sinh còn nộp được.
     * Hạn nộp tính hết ngày due_date.
     */
    public function isOpenForSubmission(): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        return $this->due_date === null || now()->startOfDay()->lte($this->due_date);
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }
}
