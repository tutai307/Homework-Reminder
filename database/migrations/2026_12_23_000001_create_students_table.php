<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Danh sách học sinh của lớp. Học sinh không đăng nhập bằng tài khoản,
     * mà dùng mã cá nhân (access_code) do giáo viên phát.
     */
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
            $table->string('name', 100);
            $table->string('access_code', 10);
            $table->timestamps();

            $table->unique(['class_id', 'access_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
