<?php

namespace Tests\Feature;

use App\Jobs\CheckCertificate;
use App\Models\AlertChannel;
use App\Models\Monitor;
use App\Models\User;
use App\Notifications\CertificateExpiring;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CertificateAlertTest extends TestCase
{
    use RefreshDatabase;

    private Monitor $monitor;

    private AlertChannel $channel;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->monitor = Monitor::factory()->up()->create(['name' => 'Shop', 'url' => 'https://shop.example.com']);
        $this->channel = AlertChannel::factory()->for($this->monitor->team)->create();
    }

    public function test_a_certificate_close_to_expiry_sends_one_alert(): void
    {
        $theirs = AlertChannel::factory()->create();
        $unconfirmed = AlertChannel::factory()->unconfirmed()->for($this->monitor->team)->create();
        $this->fakeCertificate(now()->addDays(10));

        $this->check();
        $this->check();

        Notification::assertSentToTimes($this->channel, CertificateExpiring::class, 1);
        Notification::assertNotSentTo([$theirs, $unconfirmed], CertificateExpiring::class);
        $this->assertNotNull($this->monitor->fresh()->certificate_alerted_at);
    }

    public function test_a_certificate_far_from_expiry_is_stored_without_an_alert(): void
    {
        $expiresAt = now()->addDays(60)->startOfSecond();
        $this->fakeCertificate($expiresAt);

        $this->check();

        Notification::assertNothingSent();
        $this->assertEquals($expiresAt, $this->monitor->fresh()->certificate_expires_at);
    }

    public function test_the_alert_is_sent_exactly_at_fourteen_days(): void
    {
        $this->fakeCertificate(now()->addDays(CheckCertificate::DAYS_BEFORE_ALERT)->addHour());
        $this->check();
        Notification::assertNothingSent();

        $this->travel(2)->hours();
        $this->check();
        Notification::assertSentToTimes($this->channel, CertificateExpiring::class, 1);
    }

    public function test_a_renewed_certificate_gets_its_own_alert(): void
    {
        $this->fakeCertificate(now()->addDays(10));
        $this->check();

        $this->fakeCertificate(now()->addDays(90));
        $this->check();
        $this->assertNull($this->monitor->fresh()->certificate_alerted_at);

        $this->travel(80)->days();
        $this->check();

        Notification::assertSentToTimes($this->channel, CertificateExpiring::class, 2);
    }

    public function test_an_expired_certificate_sends_no_warning(): void
    {
        // Regular checks fail on it and send a down alert.
        $this->fakeCertificate(now()->subDay());

        $this->check();

        Notification::assertNothingSent();
    }

    public function test_paused_and_http_monitors_are_not_checked(): void
    {
        $this->fakeCertificate(now()->addDays(10));
        $paused = Monitor::factory()->paused()->for($this->monitor->team)->create();
        $plain = Monitor::factory()->for($this->monitor->team)->create(['url' => 'http://shop.example.com']);

        CheckCertificate::dispatchSync($paused->id);
        CheckCertificate::dispatchSync($plain->id);

        Notification::assertNothingSent();
        $this->assertNull($paused->fresh()->certificate_expires_at);
        $this->assertNull($plain->fresh()->certificate_expires_at);
    }

    public function test_a_certificate_that_cannot_be_read_changes_nothing(): void
    {
        $this->fakeCertificate(now()->addDays(60));
        $this->check();
        $expiresAt = $this->monitor->fresh()->certificate_expires_at;

        $this->fakeCertificate(null);
        $this->check();

        $this->assertEquals($expiresAt, $this->monitor->fresh()->certificate_expires_at);
    }

    public function test_the_alert_names_the_monitor_and_the_date(): void
    {
        $this->fakeCertificate(CarbonImmutable::parse('2027-01-05 12:00', 'UTC'));
        $this->travelTo(CarbonImmutable::parse('2026-12-26 12:00', 'UTC'));
        $this->check();
        $notification = new CertificateExpiring($this->monitor->fresh());

        $text = $notification->toTelegram($this->channel);
        $payload = $notification->toWebhook($this->channel);
        $mail = $notification->toMail($this->channel)->render();

        $this->assertStringContainsString('Shop', $text);
        $this->assertStringContainsString('2027-01-05 19:00 UTC+7 (in 10 days)', $text);
        $this->assertSame('certificate.expiring', $payload['event']);
        $this->assertSame('2027-01-05T12:00:00+00:00', $payload['certificate']['expires_at']);
        $this->assertSame($this->monitor->id, $payload['monitor']['id']);
        $this->assertStringContainsString('2027-01-05 19:00 UTC+7', $mail);
    }

    public function test_the_daily_command_queues_only_active_https_monitors(): void
    {
        Queue::fake();
        $paused = Monitor::factory()->paused()->create();
        $plain = Monitor::factory()->create(['url' => 'http://example.com']);
        $upperCase = Monitor::factory()->create(['url' => 'HTTPS://example.com']);

        $this->artisan('monitors:check-certificates')->assertSuccessful();

        Queue::assertPushed(CheckCertificate::class, 2);
        foreach ([$this->monitor, $upperCase] as $monitor) {
            Queue::assertPushed(CheckCertificate::class, fn (CheckCertificate $job) => $job->monitorId === $monitor->id);
        }
    }

    public function test_the_monitor_page_shows_when_the_certificate_expires(): void
    {
        $user = User::factory()->create();
        $this->monitor->team->users()->attach($user);
        $this->monitor->update(['certificate_expires_at' => '2027-01-05 12:00']);

        $this->withoutVite()->actingAs($user)->get("/monitors/{$this->monitor->id}")
            ->assertSee('Certificate expires 2027-01-05 19:00 UTC+7');
    }

    public function test_adding_a_monitor_checks_its_certificate_right_away(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->monitor->team->users()->attach($user);

        $this->actingAs($user)->post('/monitors', [
            'name' => 'Blog',
            'url' => 'https://blog.example.com',
            'interval_seconds' => 60,
            'timeout_seconds' => 10,
            'expected_status' => 200,
            'is_active' => true,
        ]);

        $blog = Monitor::where('name', 'Blog')->sole();
        Queue::assertPushed(CheckCertificate::class, fn (CheckCertificate $job) => $job->monitorId === $blog->id);
    }

    public function test_a_new_url_forgets_the_old_certificate_and_checks_again(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->monitor->team->users()->attach($user);
        $this->monitor->update(['certificate_expires_at' => now()->addDays(10), 'certificate_alerted_at' => now()]);
        $form = ['name' => 'Shop', 'interval_seconds' => 60, 'timeout_seconds' => 10, 'expected_status' => 200, 'is_active' => true];

        $this->actingAs($user)->put("/monitors/{$this->monitor->id}", [...$form, 'url' => 'https://shop.example.com']);
        $this->assertNotNull($this->monitor->fresh()->certificate_expires_at);
        Queue::assertNothingPushed();

        $this->actingAs($user)->put("/monitors/{$this->monitor->id}", [...$form, 'url' => 'https://new-shop.example.com']);
        $this->assertNull($this->monitor->fresh()->certificate_expires_at);
        $this->assertNull($this->monitor->fresh()->certificate_alerted_at);
        Queue::assertPushed(CheckCertificate::class, 1);
    }

    private function check(): void
    {
        CheckCertificate::dispatchSync($this->monitor->id);
    }
}
