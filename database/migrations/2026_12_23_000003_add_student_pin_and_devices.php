<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PIN do học sinh tự đặt (chống dùng mã của bạn khác) và ghi nhận thiết bị
     * để giáo viên phát hiện làm hộ.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('pin_hash')->nullable()->after('access_code');
            $table->timestamp('last_login_at')->nullable()->after('pin_hash');
            $table->timestamp('previous_login_at')->nullable()->after('last_login_at');
        });

        // Các thiết bị (trình duyệt) học sinh đã dùng; device_hash là SHA-256 của cookie thiết bị
        Schema::create('student_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('device_hash', 64);
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');

            $table->unique(['student_id', 'device_hash']);
            $table->index('device_hash');
        });

        Schema::table('exercise_submissions', function (Blueprint $table) {
            $table->string('device_hash', 64)->nullable()->after('submitted_at');
            $table->string('ip_address', 45)->nullable()->after('device_hash');
            $table->string('user_agent', 255)->nullable()->after('ip_address');
            $table->boolean('from_new_device')->default(false)->after('user_agent');
        });
    }

    public function down(): void
    {
        Schema::table('exercise_submissions', function (Blueprint $table) {
            $table->dropColumn(['device_hash', 'ip_address', 'user_agent', 'from_new_device']);
        });

        Schema::dropIfExists('student_devices');

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['pin_hash', 'last_login_at', 'previous_login_at']);
        });
    }
};
