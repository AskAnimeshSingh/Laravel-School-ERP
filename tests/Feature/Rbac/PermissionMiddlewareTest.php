<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_parent_cannot_open_users_module(): void
    {
        $user = User::factory()->role('parent')->create();

        $this->assertFalse($user->hasPermission('users.manage'));

        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_accountant_has_fee_collect_permission(): void
    {
        $user = User::factory()->role('accountant')->create();

        $this->assertTrue($user->hasPermission('fees.collect'));
        $this->assertFalse($user->hasPermission('permissions.manage'));
    }
}
