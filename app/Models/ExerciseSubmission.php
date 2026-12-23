<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExerciseSubmission extends Model
{
    protected $fillable = [
        'exercise_id',
        'student_id',
        'answers',
        'results',
        'score',
        'max_score',
        'correct_count',
        'submitted_at',
        'device_hash',
        'ip_address',
        'user_agent',
        'from_new_device',
    ];

    protected $casts = [
        'from_new_device' => 'boolean',
        'answers' => 'array',
        'results' => 'array',
        'score' => 'float',
        'max_score' => 'float',
        'submitted_at' => 'datetime',
    ];

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Điểm quy về thang 10.
     */
    public function scoreOutOfTen(): float
    {
        if ($this->max_score <= 0) {
            return 0;
        }

        return round($this->score / $this->max_score * 10, 1);
    }
}
