<?php

namespace Tests\Feature;

use App\Jobs\CheckMonitor;
use App\Models\AlertChannel;
use App\Models\Monitor;
use App\Models\Team;
use App\Models\User;
use App\Notifications\ConfirmAlertAddress;
use App\Notifications\MonitorDown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AlertChannelConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        $this->user = User::factory()->create(['name' => 'BUY NOW', 'email' => 'ada@example.com']);
        $this->team = Team::factory()->hasAttached($this->user)->create(['name' => 'BUY NOW']);
    }

    public function test_a_new_address_must_be_confirmed_by_its_owner(): void
    {
        $this->add('ops@example.com')->assertRedirect('/alert-channels');

        $channel = $this->team->alertChannels()->sole();
        $this->assertNull($channel->confirmed_at);
        Notification::assertSentToTimes($channel, ConfirmAlertAddress::class, 1);
        $this->get('/alert-channels')->assertSee('Waiting for confirmation')->assertSee('Nobody receives alerts');

        $this->post('/logout');
        $link = $this->linkFor($channel);

        $this->get($link)->assertOk()->assertSee('Yes, send me alerts');
        $this->assertNull($channel->fresh()->confirmed_at, 'Opening the link is not enough.');

        $this->post($link)->assertOk()->assertSee('You will receive alerts');
        $this->assertNotNull($channel->fresh()->confirmed_at);
    }

    public function test_only_confirmed_channels_receive_alerts(): void
    {
        $monitor = Monitor::factory()->up()->for($this->team)->create(['consecutive_failures' => 1]);
        $confirmed = AlertChannel::factory()->for($this->team)->create();
        $unconfirmed = AlertChannel::factory()->unconfirmed()->for($this->team)->create();
        Http::fakeSequence()->push('', 500);

        CheckMonitor::dispatchSync($monitor->id);

        Notification::assertSentTo($confirmed, MonitorDown::class);
        Notification::assertNotSentTo($unconfirmed, MonitorDown::class);
    }

    public function test_users_do_not_have_to_confirm_their_own_address(): void
    {
        $this->add('ADA@example.com')->assertRedirect('/alert-channels');

        $this->assertNotNull($this->team->alertChannels()->sole()->confirmed_at);
        Notification::assertNothingSent();
    }

    public function test_unsigned_changed_and_expired_links_do_not_work(): void
    {
        $channel = AlertChannel::factory()->unconfirmed()->create();
        $other = AlertChannel::factory()->unconfirmed()->create();
        $link = $this->linkFor($channel);
        $foreignLink = str_replace("/alert-channels/{$channel->id}/", "/alert-channels/{$other->id}/", $link);

        $this->post("/alert-channels/{$channel->id}/confirmation")->assertForbidden();
        $this->post($foreignLink)->assertForbidden();
        $this->travel(AlertChannel::DAYS_TO_CONFIRM * 24 + 1)->hours();
        $this->post($link)->assertForbidden();

        $this->assertNull($channel->fresh()->confirmed_at);
        $this->assertNull($other->fresh()->confirmed_at);
    }

    public function test_the_email_contains_nothing_that_a_spammer_can_choose(): void
    {
        $this->add('ops@example.com');
        $channel = $this->team->alertChannels()->sole();

        $mail = Notification::sent($channel, ConfirmAlertAddress::class)->sole()->toMail($channel)->render();

        $this->assertStringContainsString('ada@example.com', $mail);
        $this->assertStringNotContainsString('BUY NOW', $mail);
    }

    public function test_one_address_gets_at_most_three_requests_a_day(): void
    {
        foreach (range(1, 3) as $ignored) {
            $this->add('victim@example.com')->assertSessionHasNoErrors();
            $this->team->alertChannels()->delete();
        }

        $this->add('Victim@example.com')->assertSessionHasErrors('email');
        $this->assertDatabaseEmpty('alert_channels');

        $this->travel(25)->hours();
        $this->add('victim@example.com')->assertSessionHasNoErrors();
    }

    public function test_a_team_can_send_at_most_twenty_requests_a_day(): void
    {
        foreach (range(1, 20) as $number) {
            $this->travel(10)->seconds();
            $this->add("person{$number}@example.com")->assertSessionHasNoErrors();
        }

        $this->travel(1)->minutes();
        $this->add('person21@example.com')->assertSessionHasErrors('email');
        $this->assertDatabaseCount('alert_channels', 20);
    }

    private function add(string $email)
    {
        return $this->actingAs($this->user)->post('/alert-channels', ['type' => 'email', 'email' => $email]);
    }

    private function linkFor(AlertChannel $channel): string
    {
        return (new ConfirmAlertAddress('ada@example.com'))->toMail($channel)->actionUrl;
    }
}
