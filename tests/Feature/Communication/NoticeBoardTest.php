<?php

namespace Tests\Feature\Communication;

use App\Models\Notice;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoticeBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
    }

    public function test_principal_can_publish_notice(): void
    {
        $principal = User::factory()->role('principal')->create();

        $this->actingAs($principal)
            ->post(route('communication.notices.store'), [
                'title' => 'PTM reminder',
                'body' => 'Parent teacher meeting on Friday.',
                'audience' => 'all',
            ])
            ->assertRedirect(route('communication.notices.index'));

        $notice = Notice::query()->where('title', 'PTM reminder')->firstOrFail();
        $this->assertSame(Notice::STATUS_DRAFT, $notice->status);

        $this->actingAs($principal)
            ->post(route('communication.notices.publish', $notice))
            ->assertRedirect();

        $notice->refresh();
        $this->assertSame(Notice::STATUS_PUBLISHED, $notice->status);
        $this->assertNotNull($notice->published_at);
    }
}
