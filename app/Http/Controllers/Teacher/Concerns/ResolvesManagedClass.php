<?php

namespace App\Http\Controllers\Teacher\Concerns;

use App\Models\ClassModel;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Chọn lớp đang thao tác cho các màn hình học sinh / bài tập trực tuyến.
 */
trait ResolvesManagedClass
{
    protected function authorizeManager(User $user): void
    {
        if (!$user->canManageExercises()) {
            abort(403, 'Chỉ giáo viên mới dùng được tính năng này.');
        }
    }

    protected function authorizeClass(User $user, int $classId): void
    {
        $this->authorizeManager($user);

        if (!$user->hasAccessToClass($classId)) {
            abort(403, 'Bạn không có quyền truy cập lớp này.');
        }
    }

    /**
     * Trả về lớp được chọn, hoặc null nếu người dùng cần chọn lớp trước.
     */
    protected function resolveClass(Request $request, User $user): ?ClassModel
    {
        $this->authorizeManager($user);

        $classes = $this->managedClasses($user);
        if ($classes->isEmpty()) {
            abort(403, 'Bạn chưa được gán lớp nào. Vui lòng liên hệ admin.');
        }

        $classId = $request->integer('class_id');
        if (!$classId) {
            if ($classes->count() > 1) {
                return null;
            }
            $classId = $classes->first()->id;
        }

        $this->authorizeClass($user, $classId);

        return ClassModel::findOrFail($classId);
    }

    protected function managedClasses(User $user)
    {
        return $user->isAdmin()
            ? ClassModel::orderBy('name')->get()
            : $user->classes()->orderBy('name')->get();
    }
}
