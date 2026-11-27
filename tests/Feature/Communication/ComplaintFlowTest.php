<?php

namespace Tests\Feature\Communication;

use App\Models\Complaint;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
    }

    public function test_parent_can_raise_and_list_complaint(): void
    {
        $parent = User::factory()->role('parent')->create();

        $this->actingAs($parent)
            ->post(route('communication.complaints.store'), [
                'subject' => 'Bus timing',
                'body' => 'Morning bus arrived late twice this week.',
                'category' => 'transport',
            ])
            ->assertRedirect();

        $complaint = Complaint::query()->firstOrFail();
        $this->assertStringStartsWith('CMP/', $complaint->ticket_no);

        $this->actingAs($parent)
            ->get(route('communication.complaints.index'))
            ->assertOk()
            ->assertSee('Bus timing');
    }
}
