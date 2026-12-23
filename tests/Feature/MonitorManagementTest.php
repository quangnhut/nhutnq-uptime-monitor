<?php

namespace Tests\Feature;

use App\Enums\MonitorStatus;
use App\Enums\TeamRole;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonitorManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->team = Team::factory()->hasAttached($this->user, ['role' => TeamRole::Owner])->create();
    }

    public function test_guests_cannot_reach_monitors(): void
    {
        $monitor = Monitor::factory()->create();

        $this->get('/monitors')->assertRedirect('/login');
        $this->post('/monitors', $this->input())->assertRedirect('/login');
        $this->delete("/monitors/{$monitor->id}")->assertRedirect('/login');
        $this->assertModelExists($monitor);
    }

    public function test_the_list_shows_only_the_teams_monitors(): void
    {
        Monitor::factory()->for($this->team)->create(['name' => 'Our shop']);
        Monitor::factory()->create(['name' => 'Their shop']);

        $this->actingAs($this->user)->get('/monitors')
            ->assertOk()
            ->assertSee('Our shop')
            ->assertDontSee('Their shop');
    }

    public function test_a_user_can_add_a_monitor_to_their_team(): void
    {
        $this->actingAs($this->user)->get('/monitors/create')->assertOk();

        $this->post('/monitors', $this->input())->assertRedirect('/monitors');

        $monitor = $this->team->monitors()->sole();
        $this->assertSame('https://example.com/health', $monitor->url);
        $this->assertSame(300, $monitor->interval_seconds);
    }

    public function test_a_keyword_is_optional(): void
    {
        $this->actingAs($this->user)->post('/monitors', $this->input(['name' => 'With', 'keyword' => 'Welcome']));
        $this->post('/monitors', $this->input(['name' => 'Without', 'keyword' => '']));

        $this->assertSame('Welcome', $this->team->monitors()->where('name', 'With')->value('keyword'));
        $this->assertNull($this->team->monitors()->where('name', 'Without')->value('keyword'));
    }

    public function test_the_monitor_page_shows_the_keyword_escaped(): void
    {
        $monitor = Monitor::factory()->for($this->team)->create(['keyword' => '<script>alert(1)</script>']);

        $this->actingAs($this->user)->get("/monitors/{$monitor->id}")
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_system_fields_cannot_be_set_from_the_form(): void
    {
        $otherTeam = Team::factory()->create();

        $this->actingAs($this->user)->post('/monitors', $this->input([
            'team_id' => $otherTeam->id,
            'status' => 'up',
            'consecutive_failures' => 9,
        ]));

        $monitor = Monitor::sole();
        $this->assertTrue($monitor->team->is($this->team));
        $this->assertSame(MonitorStatus::Pending, $monitor->status);
        $this->assertSame(0, $monitor->consecutive_failures);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(array $override): void
    {
        $this->actingAs($this->user)
            ->post('/monitors', $this->input($override))
            ->assertSessionHasErrors(array_keys($override));

        $this->assertDatabaseEmpty('monitors');
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function invalidInput(): array
    {
        return [
            'missing name' => [['name' => '']],
            'not a URL' => [['url' => 'example']],
            'unsupported URL scheme' => [['url' => 'ftp://example.com']],
            'localhost' => [['url' => 'http://localhost']],
            'private address' => [['url' => 'http://192.168.1.1/admin']],
            'interval not offered' => [['interval_seconds' => 1]],
            'timeout too long' => [['timeout_seconds' => 31]],
            'impossible status code' => [['expected_status' => 999]],
            'keyword too long' => [['keyword' => str_repeat('a', 256)]],
        ];
    }

    public function test_a_url_whose_domain_points_to_an_internal_address_is_rejected(): void
    {
        $this->fakeDns(['internal.test' => ['10.0.0.5']]);

        $this->actingAs($this->user)
            ->post('/monitors', $this->input(['url' => 'https://internal.test']))
            ->assertSessionHasErrors('url');
    }

    public function test_a_url_whose_domain_does_not_resolve_yet_is_accepted(): void
    {
        $this->fakeDns(['new-site.test' => []]);

        $this->actingAs($this->user)
            ->post('/monitors', $this->input(['url' => 'https://new-site.test']))
            ->assertSessionHasNoErrors();
    }

    public function test_a_team_member_can_edit_a_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->team)->create(['next_check_at' => now()->addHour()]);

        $this->actingAs($this->user)->get("/monitors/{$monitor->id}/edit")->assertOk()->assertSee($monitor->name);
        $this->put("/monitors/{$monitor->id}", $this->input(['name' => 'Renamed', 'is_active' => '0']))
            ->assertRedirect('/monitors');

        $monitor->refresh();
        $this->assertSame('Renamed', $monitor->name);
        $this->assertFalse($monitor->is_active);
        $this->assertTrue($monitor->next_check_at->lessThanOrEqualTo(now()));
    }

    public function test_a_team_member_can_delete_a_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->team)->create();

        $this->actingAs($this->user)->delete("/monitors/{$monitor->id}")->assertRedirect('/monitors');

        $this->assertModelMissing($monitor);
    }

    public function test_a_member_without_the_owner_role_can_also_manage_monitors(): void
    {
        $member = User::factory()->hasAttached($this->team, ['role' => TeamRole::Member])->create();
        $monitor = Monitor::factory()->for($this->team)->create();

        $this->actingAs($member)->get("/monitors/{$monitor->id}/edit")->assertOk();
        $this->delete("/monitors/{$monitor->id}")->assertRedirect('/monitors');
    }

    public function test_another_teams_monitor_cannot_be_edited_or_deleted(): void
    {
        $monitor = Monitor::factory()->create(['name' => 'Their shop']);

        $this->actingAs($this->user)->get("/monitors/{$monitor->id}/edit")->assertForbidden();
        $this->put("/monitors/{$monitor->id}", $this->input())->assertForbidden();
        $this->delete("/monitors/{$monitor->id}")->assertForbidden();

        $this->assertSame('Their shop', $monitor->fresh()->name);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function input(array $override = []): array
    {
        return [
            'name' => 'Example',
            'url' => 'https://example.com/health',
            'interval_seconds' => '300',
            'timeout_seconds' => '10',
            'expected_status' => '200',
            'is_active' => '1',
            ...$override,
        ];
    }
}
