<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicStatusPageTest extends TestCase
{
    use RefreshDatabase;

    private StatusPage $statusPage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-01-31 12:00:00');
        $this->statusPage = StatusPage::factory()->create(['slug' => 'our-shop', 'title' => 'Our shop status']);
    }

    public function test_visitors_see_the_page_without_a_session(): void
    {
        $this->addMonitor(['name' => 'Website', 'status' => 'up']);

        $response = $this->get('/status/our-shop')
            ->assertOk()
            ->assertSeeInOrder(['Our shop status', 'Everything is up', 'Website', 'No incidents']);

        $this->assertSame([], $response->headers->getCookies());
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
    }

    public function test_an_unknown_page_is_not_found(): void
    {
        $this->get('/status/nope')->assertNotFound();
    }

    public function test_uptime_is_calculated_for_each_period(): void
    {
        $monitor = $this->addMonitor(['status' => 'up']);
        $checks = fn (int $count) => Check::factory()->count($count)->for($monitor);

        $checks(4)->create(['checked_at' => now()->subHour()]);
        $checks(3)->create(['checked_at' => now()->subDays(3)]);
        $checks(1)->failed()->create(['checked_at' => now()->subDays(3)]);
        $checks(1)->failed()->create(['checked_at' => now()->subDays(20)]);
        $checks(5)->failed()->create(['checked_at' => now()->subDays(31)]);

        // 24 hours: 4 of 4. 7 days: 7 of 8. 30 days: 7 of 9, rounded down.
        $this->get('/status/our-shop')->assertSeeInOrder([
            '24 hours', '100%',
            '7 days', '87.50%',
            '30 days', '77.77%',
        ]);
    }

    public function test_one_failure_never_shows_as_100_percent(): void
    {
        $monitor = $this->addMonitor(['status' => 'up']);
        $check = ['monitor_id' => $monitor->id, 'is_success' => true, 'checked_at' => now()];

        foreach (range(1, 5) as $ignored) {
            DB::table('checks')->insert(array_fill(0, 6000, $check));
        }
        DB::table('checks')->insert([...$check, 'is_success' => false]);

        $this->get('/status/our-shop')->assertSee('99.99%')->assertDontSee('100%');
    }

    public function test_one_monitor_down_makes_the_headline_down(): void
    {
        $this->addMonitor(['status' => 'up']);
        $down = $this->addMonitor(['name' => 'Checkout', 'status' => 'down']);
        Incident::factory()->for($down)->create(['started_at' => now()->subMinutes(5)]);

        $this->get('/status/our-shop')
            ->assertSeeInOrder(['Something is down', 'Checkout is down', 'Started 2026-01-31 18:55 UTC+7']);
    }

    public function test_a_paused_monitor_does_not_affect_the_headline(): void
    {
        $this->addMonitor(['status' => 'up']);
        $this->addMonitor(['status' => 'down', 'is_active' => false]);

        $this->get('/status/our-shop')->assertSee('Everything is up')->assertSee('Paused');
    }

    public function test_internal_details_stay_private(): void
    {
        $monitor = $this->addMonitor(['url' => 'https://secret.example.com/health?key=abc']);
        Incident::factory()->for($monitor)->resolved()->create(['cause' => 'Secret cause']);
        Monitor::factory()->for($this->statusPage->team)->create(['name' => 'Unlisted monitor']);

        $this->get('/status/our-shop')
            ->assertSee('was down for 10 minutes')
            ->assertDontSee('secret.example.com')
            ->assertDontSee('Secret cause')
            ->assertDontSee('Unlisted monitor');
    }

    public function test_the_report_is_cached_until_the_page_is_edited(): void
    {
        $monitor = $this->addMonitor(['name' => 'Website', 'status' => 'up']);
        $this->get('/status/our-shop')->assertSee('Everything is up');
        $monitor->update(['status' => 'down']);

        DB::enableQueryLog();
        $this->get('/status/our-shop')->assertSee('Everything is up');
        $this->assertCount(1, DB::getQueryLog(), 'A cached page must only look up the status page itself.');

        $user = User::factory()->hasAttached($this->statusPage->team)->create();
        $this->actingAs($user)->put("/status-pages/{$this->statusPage->id}", [
            'title' => 'Our shop status',
            'slug' => 'our-shop',
            'monitors' => [$monitor->id],
        ])->assertSessionHasNoErrors();

        $this->get('/status/our-shop')->assertSee('Something is down');
    }

    public function test_the_report_is_rebuilt_after_a_minute(): void
    {
        $monitor = $this->addMonitor(['status' => 'up']);
        $this->get('/status/our-shop')->assertSee('Everything is up');
        $monitor->update(['status' => 'down']);

        $this->travel(61)->seconds();

        $this->get('/status/our-shop')->assertSee('Something is down');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function addMonitor(array $attributes): Monitor
    {
        $monitor = Monitor::factory()->for($this->statusPage->team)->create($attributes);
        $this->statusPage->monitors()->attach($monitor);

        return $monitor;
    }
}
