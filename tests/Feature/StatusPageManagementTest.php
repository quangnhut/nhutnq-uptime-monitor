<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPageManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->team = Team::factory()->hasAttached($this->user)->create();
    }

    public function test_a_user_can_add_a_page_with_ordered_monitors(): void
    {
        $first = Monitor::factory()->for($this->team)->create(['name' => 'Z first']);
        $second = Monitor::factory()->for($this->team)->create(['name' => 'A second']);
        Monitor::factory()->for($this->team)->create(['name' => 'Not chosen']);

        $this->actingAs($this->user)->get('/status-pages/create')->assertOk()->assertSee('Z first');
        $this->post('/status-pages', [
            'title' => 'Our shop',
            'slug' => 'our-shop',
            'monitors' => [$second->id, $first->id],
            'positions' => [$first->id => 1, $second->id => 2],
        ])->assertRedirect('/status-pages');

        $this->assertSame(['Z first', 'A second'], $this->team->statusPages()->sole()->monitors->pluck('name')->all());
        $this->get('/status-pages')->assertOk()->assertSee('/status/our-shop');
    }

    public function test_another_teams_monitor_cannot_be_published(): void
    {
        $theirs = Monitor::factory()->create();

        $this->actingAs($this->user)
            ->post('/status-pages', ['title' => 'Our shop', 'slug' => 'our-shop', 'monitors' => [$theirs->id]])
            ->assertSessionHasErrors('monitors.0');

        $this->assertDatabaseEmpty('status_pages');
    }

    public function test_invalid_and_taken_addresses_are_rejected(): void
    {
        StatusPage::factory()->create(['slug' => 'taken']);

        foreach (['', 'Our Shop', '-shop', 'a--b', 'a/b', 'taken'] as $slug) {
            $this->actingAs($this->user)
                ->post('/status-pages', ['title' => 'Our shop', 'slug' => $slug])
                ->assertSessionHasErrors('slug');
        }
    }

    public function test_a_team_member_can_edit_and_delete_a_page(): void
    {
        $monitor = Monitor::factory()->for($this->team)->create();
        $statusPage = StatusPage::factory()->for($this->team)->hasAttached($monitor)->create(['slug' => 'our-shop']);

        $this->actingAs($this->user)->get("/status-pages/{$statusPage->id}/edit")->assertOk();
        $this->put("/status-pages/{$statusPage->id}", ['title' => 'New title', 'slug' => 'our-shop'])
            ->assertRedirect('/status-pages');

        $this->assertSame('New title', $statusPage->fresh()->title);
        $this->assertCount(0, $statusPage->monitors()->get());

        $this->delete("/status-pages/{$statusPage->id}")->assertRedirect('/status-pages');
        $this->assertModelMissing($statusPage);
        $this->assertModelExists($monitor);
    }

    public function test_another_teams_page_cannot_be_seen_or_changed(): void
    {
        $theirs = StatusPage::factory()->create(['title' => 'Their page']);

        $this->actingAs($this->user)->get('/status-pages')->assertDontSee('Their page');
        $this->get("/status-pages/{$theirs->id}/edit")->assertForbidden();
        $this->put("/status-pages/{$theirs->id}", ['title' => 'Mine', 'slug' => 'mine'])->assertForbidden();
        $this->delete("/status-pages/{$theirs->id}")->assertForbidden();

        $this->assertSame('Their page', $theirs->fresh()->title);
    }
}
