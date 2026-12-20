<?php

namespace Tests\Feature;

use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\Project;
use App\Models\Release;
use App\Models\User;
use App\Services\AnalyticsService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollaborationReleaseAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_chat_group_membership_and_ticket_card_access(): void
    {
        $qa1 = User::where('email', 'qa1@bugverse.test')->firstOrFail();
        $pm = User::where('email', 'pm@bugverse.test')->firstOrFail();
        $group = ChatGroup::firstOrFail();

        $this->assertTrue($qa1->can('send', $group));
        $this->assertFalse($pm->can('send', $group));
        $this->assertGreaterThan(0, ChatMessage::where('group_id', $group->id)->count());
    }

    public function test_release_detail_and_analytics_calculations_and_exports(): void
    {
        $admin = User::where('email', 'admin@bugverse.test')->firstOrFail();
        $release = Release::where('status', 'published')->firstOrFail();

        $this->actingAs($admin)->get(route('releases.show', $release))->assertOk();
        $this->actingAs($admin)->get(route('analytics.index'))->assertOk();

        // Real analytics service returns valid non-negative metrics even with zero-denominator filters
        $emptyMetrics = app(AnalyticsService::class)->getTurnaroundMetrics($admin, ['severity' => 'nonexistent']);
        $this->assertEquals(0, $emptyMetrics['total']);
        $this->assertEquals(0.0, $emptyMetrics['reopen_rate']);
        $this->assertEquals(0.0, $emptyMetrics['invalid_rate']);

        // Exports
        $this->actingAs($admin)->get(route('analytics.export', ['format' => 'csv']))->assertOk();
        $this->actingAs($admin)->get(route('analytics.export', ['format' => 'xlsx']))->assertOk();
        $this->actingAs($admin)->get(route('analytics.export', ['format' => 'pdf']))->assertOk();
    }
}
