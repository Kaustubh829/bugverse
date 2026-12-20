<?php

namespace Tests\Feature;

use App\Models\LoginAudit;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_login_records_audit_and_blocks_deactivated_users(): void
    {
        $user = User::where('email', 'qa1@bugverse.test')->firstOrFail();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('login_audits', ['email' => $user->email, 'status' => 'failed']);

        $user->update(['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('login_audits', ['email' => $user->email, 'status' => 'locked']);
    }

    public function test_unauthorized_routes_and_api_return_403_and_hide_dom_elements(): void
    {
        $qa = User::where('email', 'qa1@bugverse.test')->firstOrFail();

        $this->actingAs($qa)->get('/admin')->assertStatus(403);
        $this->actingAs($qa)->get('/admin/workflows')->assertStatus(403);
        $this->actingAs($qa)->get('/analytics/export/csv')->assertStatus(403);

        // QA Tester should not see Administration link in sidebar DOM
        $this->actingAs($qa)->get('/')->assertOk()->assertDontSee('Administration');

        // Developer cannot create tickets
        $dev = User::where('email', 'dev1@bugverse.test')->firstOrFail();
        $this->actingAs($dev)->get('/tickets/create')->assertStatus(403);
    }

    public function test_project_scoped_roles_override_global_permissions(): void
    {
        // DemoDataSeeder assigns dev1 as Developer in BVX, and Project Manager (read-only) in SYN
        $dev1 = User::where('email', 'dev1@bugverse.test')->firstOrFail();
        $bvx = Project::where('code', 'BVX')->firstOrFail();
        $syn = Project::where('code', 'SYN')->firstOrFail();

        $this->assertTrue($dev1->hasScopedPermission('ticket.pick', $bvx->id));
        $this->assertFalse($dev1->hasScopedPermission('ticket.pick', $syn->id));
    }

    public function test_cross_project_data_isolation(): void
    {
        $isolatedUser = User::create([
            'name' => 'Isolated QA',
            'email' => 'isolated@bugverse.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $qaRole = Role::where('name', 'QA Tester')->firstOrFail();
        $isolatedUser->assignRole($qaRole);

        $bvxTicket = Ticket::whereHas('project', fn ($q) => $q->where('code', 'BVX'))->firstOrFail();

        $this->actingAs($isolatedUser)->get("/tickets/{$bvxTicket->id}")->assertStatus(403);
        $this->actingAs($isolatedUser)->getJson("/api/tickets/{$bvxTicket->id}")->assertStatus(403);
    }
}
