<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_published_event_and_unpublished_announcement_with_unique_slugs(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.announcements.store'), [
            'title' => 'Library Reading Day',
            'body' => 'Bring a favorite story.',
            'type' => 'event',
            'event_date' => today()->addWeek()->toDateString(),
            'is_published' => '1',
        ])->assertRedirect(route('admin.announcements.index'));

        $event = Announcement::query()->where('title', 'Library Reading Day')->firstOrFail();
        $this->assertSame('library-reading-day', $event->slug);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'announcement_created',
            'description' => 'Created an announcement or event.',
        ]);
        $this->get(route('events.show', $event->slug))->assertOk()->assertSee('Bring a favorite story.');

        $this->post(route('admin.announcements.store'), [
            'title' => 'Library Reading Day',
            'body' => 'Draft copy.',
            'type' => 'announcement',
            'is_published' => '0',
        ])->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseHas('announcements', [
            'slug' => 'library-reading-day-2',
            'published_at' => null,
        ]);
        $this->get(route('announcements.index'))->assertDontSee('Draft copy.');
    }

    public function test_staff_cannot_manage_announcements_and_event_date_is_required(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff)
            ->get(route('admin.announcements.index'))
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->from(route('admin.announcements.create'))
            ->post(route('admin.announcements.store'), [
                'title' => 'Story time',
                'body' => 'Join us.',
                'type' => 'event',
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('event_date');

        $this->assertDatabaseCount('announcements', 0);
    }
}
