<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_read_and_mark_inquiry_as_read_with_escaped_message_content(): void
    {
        $admin = User::factory()->admin()->create();
        $inquiry = Inquiry::factory()->create([
            'message' => '<script>alert(1)</script>',
            'read_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->patch(route('admin.inquiries.read', $inquiry))
            ->assertRedirect(route('admin.inquiries.show', $inquiry));

        $this->assertNotNull($inquiry->fresh()->read_at);
    }

    public function test_staff_cannot_view_contact_inquiries(): void
    {
        $staff = User::factory()->create();
        $inquiry = Inquiry::factory()->create();

        $this->actingAs($staff)
            ->get(route('admin.inquiries.index'))
            ->assertForbidden();

        $this->get(route('admin.inquiries.show', $inquiry))->assertForbidden();
        $this->patch(route('admin.inquiries.read', $inquiry))->assertForbidden();
    }
}
