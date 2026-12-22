<?php

namespace Tests\Feature\Dashboard;

use App\Models\Admin;
use App\Models\AnnouncementBroadcast;
use App\Models\NotificationPreference;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnnouncementControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $admin = Admin::where('email', 'admin@noon.test')->firstOrFail();
        $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($admin);
    }

    public function test_publishing_role_announcement_notifies_only_opted_in_students(): void
    {
        $optedOutStudent = User::where('email', 'student.yousef@noon.test')->firstOrFail();
        $optedInStudent = User::where('email', 'student.reem@noon.test')->firstOrFail();
        $guardian = User::where('email', 'guardian.omar@noon.test')->firstOrFail();
        NotificationPreference::create([
            'user_id' => $optedOutStudent->id,
            'notification_type' => 'announcement',
            'channel' => 'database',
            'is_enabled' => false,
        ]);

        $this->post(route('dashboard.admin.announcements.store'), [
            'title' => 'تذكير باختبارات الفصل',
            'body' => 'تبدأ الاختبارات الأسبوع القادم.',
            'audience' => 'role_based',
            'roles' => ['student'],
        ])->assertRedirect();

        $announcement = AnnouncementBroadcast::where('title', 'تذكير باختبارات الفصل')->firstOrFail();
        $this->put(route('dashboard.admin.announcements.publish', $announcement))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $optedInStudent->id,
            'notifiable_type' => User::class,
            'data->announcement_id' => $announcement->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $optedOutStudent->id,
            'notifiable_type' => User::class,
            'data->announcement_id' => $announcement->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $guardian->id,
            'notifiable_type' => User::class,
            'data->announcement_id' => $announcement->id,
        ]);
        $this->assertNotNull($announcement->fresh()->published_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'announcement_published',
            'model_id' => $announcement->id,
        ]);
    }
}
