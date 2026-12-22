<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AcademicGrade;
use App\Models\AcademicSection;
use App\Models\Admin;
use App\Models\AnnouncementBroadcast;
use App\Models\AuditLog;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\SchoolAnnouncementNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAnnouncementController extends Controller
{
    private const NOTIFICATION_TYPES = [
        'announcement' => 'الإعلانات المدرسية',
        'attendance_absence' => 'الغياب',
        'exam_result' => 'نتائج الاختبارات',
        'fee_invoice' => 'الفواتير الدراسية',
        'timetable_update' => 'تغييرات الجدول',
    ];

    private const CHANNELS = ['database', 'mail', 'sms', 'push'];

    public function index(): View
    {
        return view('dashboard.admin.announcements.index', [
            'announcements' => AnnouncementBroadcast::query()->with('creator')->latest()->paginate(20),
            'grades' => AcademicGrade::query()->where('is_active', true)->orderBy('level')->get(),
            'sections' => AcademicSection::query()->where('is_active', true)->with('grade')->get(),
            'roles' => ['admin' => 'الإدارة', 'teacher' => 'المعلمون', 'student' => 'الطلاب', 'guardian' => 'أولياء الأمور'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', Rule::in(['all', 'role_based', 'grade_based', 'section_based'])],
            'roles' => ['required_if:audience,role_based', 'array'],
            'roles.*' => ['required', Rule::in(['admin', 'teacher', 'student', 'guardian'])],
            'academic_grade_id' => ['required_if:audience,grade_based', 'nullable', 'exists:academic_grades,id'],
            'academic_section_id' => ['required_if:audience,section_based', 'nullable', 'exists:academic_sections,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $audienceMeta = match ($validated['audience']) {
            'role_based' => ['roles' => array_values(array_unique($validated['roles'] ?? []))],
            'grade_based' => ['academic_grade_id' => (int) $validated['academic_grade_id']],
            'section_based' => ['academic_section_id' => (int) $validated['academic_section_id']],
            default => null,
        };

        $announcement = AnnouncementBroadcast::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'audience' => $validated['audience'],
            'audience_meta' => $audienceMeta,
            'created_by' => $request->user()->getSchoolActorId(),
            'expires_at' => $validated['expires_at'] ?? null,
        ]);
        AuditLog::log('announcement_created', $announcement);

        return back()->with('success', 'تم حفظ التعميم كمسودة. انشره لإرساله للمستهدفين.');
    }

    public function publish(AnnouncementBroadcast $announcement): RedirectResponse
    {
        if ($announcement->published_at) {
            return back()->withErrors(['announcement' => 'تم نشر هذا التعميم مسبقاً.']);
        }

        if ($announcement->expires_at && $announcement->expires_at->isPast()) {
            return back()->withErrors(['announcement' => 'انتهت صلاحية التعميم قبل نشره.']);
        }

        DB::transaction(function () use ($announcement): void {
            $lockedAnnouncement = AnnouncementBroadcast::query()->lockForUpdate()->findOrFail($announcement->id);
            if ($lockedAnnouncement->published_at) {
                throw ValidationException::withMessages(['announcement' => 'تم نشر هذا التعميم مسبقاً.']);
            }

            $lockedAnnouncement->update(['published_at' => now()]);
            $targets = $this->audienceQuery($lockedAnnouncement);

            $targets->chunkById(200, function ($users) use ($lockedAnnouncement): void {
                foreach ($users as $user) {
                    $user->notify(new SchoolAnnouncementNotification($lockedAnnouncement));
                }
            });

            $adminTargets = $this->adminAudienceQuery($lockedAnnouncement);
            $adminTargets->chunkById(200, function ($admins) use ($lockedAnnouncement): void {
                foreach ($admins as $admin) {
                    $admin->notify(new SchoolAnnouncementNotification($lockedAnnouncement));
                }
            });

            AuditLog::log('announcement_published', $lockedAnnouncement, null, [
                'audience' => $lockedAnnouncement->audience,
                'published_at' => $lockedAnnouncement->published_at->toIso8601String(),
            ]);
        });

        return back()->with('success', 'تم نشر التعميم وإرساله عبر الإشعارات داخل النظام.');
    }

    public function mine(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->where('data->type', 'announcement')
            ->latest()
            ->paginate(20);

        return view('dashboard.announcements.index', compact('notifications'));
    }

    public function markRead(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        abort_unless(
            $notification->notifiable_id === $request->user()->id
                && $notification->notifiable_type === $request->user()::class,
            404
        );

        $notification->markAsRead();

        return back()->with('success', 'تم تحديث حالة الإشعار.');
    }

    public function preferences(Request $request): View
    {
        return view('dashboard.notifications.preferences', [
            'preferences' => $request->user()->notificationPreferences
                ->groupBy('notification_type')
                ->map(fn ($records) => $records->keyBy('channel')),
            'notificationTypes' => self::NOTIFICATION_TYPES,
            'channels' => self::CHANNELS,
            'channelLabels' => ['database' => 'داخل النظام', 'mail' => 'البريد الإلكتروني', 'sms' => 'رسائل SMS', 'push' => 'إشعارات Push'],
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['required', 'array'],
            'preferences.*.*' => ['required', 'boolean'],
        ]);

        foreach ($validated['preferences'] as $type => $channels) {
            abort_unless(array_key_exists($type, self::NOTIFICATION_TYPES), 422);

            foreach ($channels as $channel => $enabled) {
                abort_unless(in_array($channel, self::CHANNELS, true), 422);
                NotificationPreference::updateOrCreate(
                    [
                        'user_id' => $request->user()->getSchoolActorId(),
                        'notification_type' => $type,
                        'channel' => $channel,
                    ],
                    ['is_enabled' => (bool) $enabled]
                );
            }
        }

        AuditLog::log('notification_preferences_updated', $request->user());

        return back()->with('success', 'تم حفظ تفضيلات الإشعارات.');
    }

    private function audienceQuery(AnnouncementBroadcast $announcement): Builder
    {
        $query = User::query()
            ->where('status', 'active')
            ->whereDoesntHave('notificationPreferences', function (Builder $preferences): void {
                $preferences->where('notification_type', 'announcement')
                    ->where('channel', 'database')
                    ->where('is_enabled', false);
            });

        return match ($announcement->audience) {
            'role_based' => $query->whereHas('roles', fn (Builder $roles) => $roles
                ->where('roles.guard_name', 'web')
                ->whereIn('roles.name', collect($announcement->audience_meta['roles'] ?? [])->map(static fn (string $role): string => ucfirst($role)))),
            'grade_based' => $query->where(function (Builder $users) use ($announcement): void {
                $gradeId = $announcement->audience_meta['academic_grade_id'];
                $users->whereHas('studentEnrollments.section', fn (Builder $sections) => $sections->where('academic_grade_id', $gradeId))
                    ->orWhereHas('children.studentEnrollments.section', fn (Builder $sections) => $sections->where('academic_grade_id', $gradeId));
            }),
            'section_based' => $query->where(function (Builder $users) use ($announcement): void {
                $sectionId = $announcement->audience_meta['academic_section_id'];
                $users->whereHas('studentEnrollments', fn (Builder $enrollments) => $enrollments->where('academic_section_id', $sectionId)->where('status', 'active'))
                    ->orWhereHas('children.studentEnrollments', fn (Builder $enrollments) => $enrollments->where('academic_section_id', $sectionId)->where('status', 'active'));
            }),
            default => $query,
        };
    }

    private function adminAudienceQuery(AnnouncementBroadcast $announcement): Builder
    {
        $query = Admin::query()
            ->where('status', 'active')
            ->whereDoesntHave('notificationPreferences', function (Builder $preferences): void {
                $preferences->where('notification_type', 'announcement')
                    ->where('channel', 'database')
                    ->where('is_enabled', false);
            });

        if ($announcement->audience === 'all') {
            return $query;
        }

        if ($announcement->audience !== 'role_based'
            || ! in_array('admin', $announcement->audience_meta['roles'] ?? [], true)) {
            return $query->whereKey([]);
        }

        return $query->whereHas('roles', fn (Builder $roles) => $roles
            ->where('roles.name', 'Admin')
            ->where('roles.guard_name', 'admin'));
    }
}
