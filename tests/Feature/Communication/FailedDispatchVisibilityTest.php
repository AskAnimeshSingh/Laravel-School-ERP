<?php

namespace Tests\Feature\Communication;

use App\Models\MessageDispatch;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FailedDispatchVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
    }

    public function test_it_user_can_view_failed_dispatches_teacher_cannot(): void
    {
        MessageDispatch::query()->create([
            'event_key' => 'student.absent',
            'channel' => MessageDispatch::CHANNEL_SMS,
            'recipient_address' => '9999999999',
            'locale' => 'en',
            'subject' => null,
            'body' => 'Test failure row',
            'status' => MessageDispatch::STATUS_FAILED,
            'error_message' => 'SMS provider not enabled',
            'attempts' => 1,
            'failed_at' => now(),
        ]);

        $itUser = User::factory()->role('it')->create();
        $teacher = User::factory()->role('teacher')->create();

        $this->actingAs($itUser)
            ->get(route('communication.dispatches.index', ['status' => 'failed']))
            ->assertOk()
            ->assertSee('failed');

        $this->actingAs($teacher)
            ->get(route('communication.dispatches.index'))
            ->assertForbidden();
    }
}
