<?php

namespace Tests\Feature;

use App\Enums\TeamRole;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MaintenanceWindowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Monitor $monitor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-01-31 12:00:00');
        $this->user = User::factory()->create();
        $team = Team::factory()->hasAttached($this->user, ['role' => TeamRole::Member])->create();
        $this->monitor = Monitor::factory()->for($team)->create();
    }

    public function test_a_team_member_can_schedule_maintenance(): void
    {
        $this->actingAs($this->user)
            ->post($this->url(), ['starts_at' => '2026-02-01T22:00', 'ends_at' => '2026-02-02T01:30'])
            ->assertRedirect("/monitors/{$this->monitor->id}");

        $window = $this->monitor->maintenanceWindows()->sole();
        $this->assertSame('2026-02-01 15:00:00', $window->starts_at->toDateTimeString());
        $this->assertSame('2026-02-01 18:30:00', $window->ends_at->toDateTimeString());
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_times_are_rejected(array $input, string $error): void
    {
        $this->actingAs($this->user)->post($this->url(), $input)->assertSessionHasErrors($error);

        $this->assertDatabaseEmpty('maintenance_windows');
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'missing start' => [['ends_at' => '2026-02-01T10:00'], 'starts_at'],
            'not a date' => [['starts_at' => 'tomorrow-ish', 'ends_at' => '2026-02-01T10:00'], 'starts_at'],
            'end before start' => [['starts_at' => '2026-02-01T10:00', 'ends_at' => '2026-02-01T09:00'], 'ends_at'],
            'already over' => [['starts_at' => '2026-01-30T10:00', 'ends_at' => '2026-01-31T11:00'], 'ends_at'],
            'over in Vietnam time' => [['starts_at' => '2026-01-31T14:00', 'ends_at' => '2026-01-31T15:00'], 'ends_at'],
        ];
    }

    public function test_the_page_lists_current_and_upcoming_maintenance_only(): void
    {
        MaintenanceWindow::factory()->for($this->monitor)->create(['starts_at' => '2026-01-30 10:00', 'ends_at' => '2026-01-30 11:00']);
        MaintenanceWindow::factory()->for($this->monitor)->create(['starts_at' => '2026-01-31 11:00', 'ends_at' => '2026-01-31 13:00']);
        MaintenanceWindow::factory()->for($this->monitor)->create(['starts_at' => '2026-02-03 08:00', 'ends_at' => '2026-02-03 09:00']);

        $this->actingAs($this->user)->get("/monitors/{$this->monitor->id}")
            ->assertSee('In maintenance until 2026-01-31 20:00 UTC+7')
            ->assertSeeInOrder(['2026-01-31 18:00 to 2026-01-31 20:00 UTC+7', '2026-02-03 15:00 to 2026-02-03 16:00 UTC+7'])
            ->assertDontSee('2026-01-30 17:00');
    }

    public function test_a_team_member_can_remove_maintenance(): void
    {
        $window = MaintenanceWindow::factory()->for($this->monitor)->create();

        $this->actingAs($this->user)->delete($this->url($window))->assertRedirect("/monitors/{$this->monitor->id}");

        $this->assertModelMissing($window);
    }

    public function test_another_teams_monitor_cannot_get_or_lose_maintenance(): void
    {
        $theirs = Monitor::factory()->create();
        $window = MaintenanceWindow::factory()->for($theirs)->create();

        $this->actingAs($this->user)
            ->post("/monitors/{$theirs->id}/maintenance-windows", ['starts_at' => '2026-02-01T10:00', 'ends_at' => '2026-02-01T11:00'])
            ->assertForbidden();
        $this->delete("/monitors/{$theirs->id}/maintenance-windows/{$window->id}")->assertForbidden();

        $this->assertModelExists($window);
        $this->assertSame(1, MaintenanceWindow::count());
    }

    public function test_another_monitors_window_cannot_be_removed_through_this_monitor(): void
    {
        $theirWindow = MaintenanceWindow::factory()->create();

        $this->actingAs($this->user)->delete($this->url($theirWindow))->assertNotFound();

        $this->assertModelExists($theirWindow);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->post($this->url(), [])->assertRedirect('/login');
    }

    private function url(?MaintenanceWindow $window = null): string
    {
        return "/monitors/{$this->monitor->id}/maintenance-windows".($window ? "/{$window->id}" : '');
    }
}
