<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hình minh hoạ của câu hỏi, lưu dạng data URL (JPEG/PNG/WEBP) ngay trong DB
     * vì ổ đĩa trên Railway không giữ file qua các lần deploy.
     */
    public function up(): void
    {
        Schema::table('exercise_questions', function (Blueprint $table) {
            $table->longText('image')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('exercise_questions', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
