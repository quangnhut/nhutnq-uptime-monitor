<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\AlertChannel;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Notifications\MonitorDown;
use App\Notifications\MonitorRecovered;
use App\Services\TelegramException;
use App\Services\WebhookException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class IncidentAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_outage_sends_one_down_alert_and_one_recovery_alert(): void
    {
        Notification::fake();
        $monitor = Monitor::factory()->up()->create();
        $channel = AlertChannel::factory()->for($monitor->team)->create();

        $this->runChecks($monitor, 500);
        Notification::assertNothingSent();

        $this->runChecks($monitor, 500, 500, 500);
        Notification::assertSentToTimes($channel, MonitorDown::class, 1);
        Notification::assertNotSentTo($channel, MonitorRecovered::class);

        $this->runChecks($monitor, 200, 200);
        Notification::assertSentToTimes($channel, MonitorDown::class, 1);
        Notification::assertSentToTimes($channel, MonitorRecovered::class, 1);
    }

    public function test_every_channel_of_the_team_is_alerted_and_no_other(): void
    {
        Notification::fake();
        $monitor = Monitor::factory()->up()->create();
        $ours = AlertChannel::factory()->count(2)->for($monitor->team)->create();
        $theirs = AlertChannel::factory()->create();

        $this->runChecks($monitor, 500, 500);

        Notification::assertSentTo($ours, MonitorDown::class);
        Notification::assertNotSentTo($theirs, MonitorDown::class);
    }

    public function test_an_outage_during_maintenance_sends_no_alert(): void
    {
        Notification::fake();
        $monitor = Monitor::factory()->up()->create();
        AlertChannel::factory()->for($monitor->team)->create();
        MaintenanceWindow::factory()->for($monitor)->current()->create();

        $this->runChecks($monitor, 500, 500, 500, 200);

        Notification::assertNothingSent();
        $this->assertDatabaseEmpty('incidents');
    }

    public function test_a_website_still_down_after_maintenance_is_alerted_on_the_next_failure(): void
    {
        Notification::fake();
        $monitor = Monitor::factory()->up()->create();
        $channel = AlertChannel::factory()->for($monitor->team)->create();
        MaintenanceWindow::factory()->for($monitor)->create(['starts_at' => now()->subHour(), 'ends_at' => now()->addMinutes(5)]);

        $this->runChecks($monitor, 500, 500);
        Notification::assertNothingSent();

        $this->travel(5)->minutes();
        $this->runChecks($monitor, 500);

        Notification::assertSentToTimes($channel, MonitorDown::class, 1);
        $this->assertNull($monitor->incidents()->sole()->resolved_at);
    }

    public function test_an_incident_from_before_maintenance_still_sends_its_recovery(): void
    {
        Notification::fake();
        $monitor = Monitor::factory()->down()->create();
        $channel = AlertChannel::factory()->for($monitor->team)->create();
        Incident::factory()->for($monitor)->create();
        MaintenanceWindow::factory()->for($monitor)->current()->create();

        $this->runChecks($monitor, 200);

        Notification::assertSentTo($channel, MonitorRecovered::class);
    }

    public function test_maintenance_of_another_monitor_or_in_the_future_does_not_hold_alerts_back(): void
    {
        Notification::fake();
        $monitor = Monitor::factory()->up()->create();
        $channel = AlertChannel::factory()->for($monitor->team)->create();
        MaintenanceWindow::factory()->for($monitor)->create();
        MaintenanceWindow::factory()->current()->create();

        $this->runChecks($monitor, 500, 500);

        Notification::assertSentTo($channel, MonitorDown::class);
    }

    public function test_alerts_are_queued_separately_with_retries(): void
    {
        Queue::fake();
        $incident = Incident::factory()->create();

        Notification::send(AlertChannel::factory()->count(2)->create(), new MonitorDown($incident));

        // One job per address, so a retry never emails the other address again.
        Queue::assertPushedOn('alerts', SendQueuedNotifications::class);
        Queue::assertPushedTimes(SendQueuedNotifications::class, 2);
        Queue::assertPushed(fn (SendQueuedNotifications $job) => $job->tries === 5 && $job->backoff() === [10, 60, 300, 900]);
    }

    public function test_an_alert_is_sent_only_when_the_transaction_commits(): void
    {
        // Uses the sync queue, because Queue::fake() ignores "after commit".
        $incident = Incident::factory()->create();
        $channel = AlertChannel::factory()->create();
        $sent = fn () => Mail::getSymfonyTransport()->messages()->count();

        try {
            DB::transaction(function () use ($channel, $incident) {
                $channel->notify(new MonitorDown($incident));

                throw new RuntimeException;
            });
        } catch (RuntimeException) {
        }
        $this->assertSame(0, $sent());

        DB::transaction(function () use ($channel, $incident, $sent) {
            $channel->notify(new MonitorDown($incident));
            $this->assertSame(0, $sent());
        });
        $this->assertSame(1, $sent());
    }

    public function test_the_emails_explain_what_happened(): void
    {
        $monitor = Monitor::factory()->create(['name' => 'Our shop', 'url' => 'https://shop.example.com']);
        $incident = Incident::factory()->for($monitor)->create([
            'started_at' => '2026-01-01 12:00:00',
            'resolved_at' => '2026-01-01 13:05:00',
            'cause' => 'Expected status 200, got 500',
        ]);
        $channel = AlertChannel::factory()->create();

        $down = (new MonitorDown($incident))->toMail($channel);
        $this->assertSame('Our shop is down', $down->subject);
        $this->assertStringContainsString('https://shop.example.com', $down->render());
        $this->assertStringContainsString('Expected status 200, got 500', $down->render());
        $this->assertStringContainsString('2026-01-01 19:00 UTC+7', $down->render());

        $recovered = (new MonitorRecovered($incident))->toMail($channel);
        $this->assertSame('Our shop is up again', $recovered->subject);
        $this->assertStringContainsString('It was down for 1 hour 5 minutes.', $recovered->render());
    }

    public function test_telegram_channels_get_both_alerts(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $monitor = Monitor::factory()->create(['name' => 'Our shop']);
        $incident = Incident::factory()->for($monitor)->resolved()->create(['cause' => 'Expected status 200, got 500']);
        $channel = AlertChannel::factory()->telegram()->for($monitor->team)->create();

        $channel->notify(new MonitorDown($incident));
        $channel->notify(new MonitorRecovered($incident));

        $texts = Http::recorded()->map(fn (array $pair) => $pair[0]['text']);
        $this->assertCount(2, $texts);
        $this->assertStringContainsString('Our shop is down', $texts[0]);
        $this->assertStringContainsString('Expected status 200, got 500', $texts[0]);
        $this->assertStringContainsString('Our shop is up again', $texts[1]);
        $this->assertStringContainsString('It was down for 10 minutes.', $texts[1]);
    }

    public function test_telegram_alerts_use_the_alerts_queue(): void
    {
        Queue::fake();

        AlertChannel::factory()->telegram()->create()->notify(new MonitorDown(Incident::factory()->create()));

        Queue::assertPushedOn('alerts', SendQueuedNotifications::class);
    }

    public function test_telegram_errors_are_retried_without_revealing_the_token(): void
    {
        $channel = AlertChannel::factory()->telegram()->create();
        $incident = Incident::factory()->create();
        $token = $channel->config['bot_token'];
        $failures = [
            Http::failedConnection("cURL error 28 for https://api.telegram.org/bot{$token}/sendMessage"),
            Http::response(['ok' => false, 'description' => 'Too Many Requests'], 429),
        ];

        foreach ($failures as $failure) {
            Http::swap(new Factory);
            Http::fake(['*' => $failure]);

            try {
                $channel->notify(new MonitorDown($incident));
                $this->fail('The job must fail, so the queue tries again.');
            } catch (TelegramException $exception) {
                $this->assertStringNotContainsString($token, (string) $exception);
            }
        }
    }

    public function test_webhook_channels_get_both_alerts(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('ok')]);
        $monitor = Monitor::factory()->create(['name' => 'Our shop', 'url' => 'https://shop.example.com']);
        $incident = Incident::factory()->for($monitor)->create([
            'started_at' => '2026-01-01 12:00:00',
            'cause' => 'Expected status 200, got 500',
        ]);
        $channel = AlertChannel::factory()->webhook()->for($monitor->team)->create();

        $channel->notify(new MonitorDown($incident));
        $incident->update(['resolved_at' => '2026-01-01 12:10:00']);
        $channel->notify(new MonitorRecovered($incident));

        [$down, $recovered] = Http::recorded()->map(fn (array $pair) => $pair[0])->all();
        $this->assertSame($channel->config['webhook_url'], $down->url());
        $this->assertSame('monitor.down', $down['event']);
        $this->assertStringContainsString('Our shop is down', $down['text']);
        $this->assertSame(['id' => $monitor->id, 'name' => 'Our shop', 'url' => 'https://shop.example.com'], $down['monitor']);
        $this->assertSame([
            'id' => $incident->id,
            'started_at' => '2026-01-01T12:00:00+00:00',
            'resolved_at' => null,
            'cause' => 'Expected status 200, got 500',
        ], $down['incident']);
        $this->assertSame('monitor.recovered', $recovered['event']);
        $this->assertStringContainsString('It was down for 10 minutes.', $recovered['text']);
        $this->assertSame('2026-01-01T12:10:00+00:00', $recovered['incident']['resolved_at']);
    }

    public function test_webhook_alerts_are_signed_with_the_channels_secret(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('ok')]);
        $this->travelTo('2026-01-01 12:00:00');
        $channel = AlertChannel::factory()->webhook()->create();
        $notification = new MonitorDown(Incident::factory()->create());
        $notification->id = 'a0f6c1de-58b0-4c3e-9d55-3f1e2b7a9c10';

        $channel->notify($notification);

        $request = Http::recorded()->sole()[0];
        $secretKey = base64_decode(substr($channel->config['signing_secret'], 6));
        $signed = "a0f6c1de-58b0-4c3e-9d55-3f1e2b7a9c10.1767268800.{$request->body()}";
        $this->assertSame(['a0f6c1de-58b0-4c3e-9d55-3f1e2b7a9c10'], $request->header('webhook-id'));
        $this->assertSame(['1767268800'], $request->header('webhook-timestamp'));
        $this->assertSame(['v1,'.base64_encode(hash_hmac('sha256', $signed, $secretKey, true))], $request->header('webhook-signature'));
        $this->assertSame('monitor.down', json_decode($request->body(), true)['event']);
    }

    public function test_webhooks_added_before_signing_still_get_unsigned_alerts(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('ok')]);
        $channel = AlertChannel::factory()->webhook()->create(['config' => ['webhook_url' => 'https://hooks.example.com/old']]);

        $channel->notify(new MonitorDown(Incident::factory()->create()));

        $request = Http::recorded()->sole()[0];
        $this->assertNotEmpty($request->header('webhook-id'));
        $this->assertSame([], $request->header('webhook-signature'));
    }

    public function test_webhook_alerts_use_the_alerts_queue(): void
    {
        Queue::fake();

        AlertChannel::factory()->webhook()->create()->notify(new MonitorDown(Incident::factory()->create()));

        Queue::assertPushedOn('alerts', SendQueuedNotifications::class);
    }

    public function test_webhook_errors_are_retried_without_revealing_the_url(): void
    {
        $channel = AlertChannel::factory()->webhook()->create();
        $incident = Incident::factory()->create();
        $url = $channel->config['webhook_url'];
        $failures = [
            Http::failedConnection("cURL error 28 for {$url}"),
            Http::response('server error', 500),
            Http::response('', 302, ['Location' => 'https://example.com/']),
        ];

        foreach ($failures as $failure) {
            Http::swap(new Factory);
            Http::fake(['*' => $failure]);

            try {
                $channel->notify(new MonitorDown($incident));
                $this->fail('The job must fail, so the queue tries again.');
            } catch (WebhookException $exception) {
                $this->assertStringNotContainsString($url, (string) $exception);
            }
        }
    }

    public function test_a_webhook_whose_domain_now_points_inside_is_not_called(): void
    {
        $channel = AlertChannel::factory()->webhook()->create();
        $this->fakeDns([parse_url($channel->config['webhook_url'], PHP_URL_HOST) => ['10.0.0.5']]);
        Http::fake();

        try {
            $channel->notify(new MonitorDown(Incident::factory()->create()));
            $this->fail('The job must fail.');
        } catch (WebhookException $exception) {
            $this->assertSame('The webhook URL must point to a public website.', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    private function runChecks(Monitor $monitor, int ...$statusCodes): void
    {
        Http::swap(new Factory);
        $responses = Http::fakeSequence();

        foreach ($statusCodes as $statusCode) {
            $responses->push('', $statusCode);
        }

        foreach ($statusCodes as $statusCode) {
            CheckMonitor::dispatchSync($monitor->id);
        }
    }
}
