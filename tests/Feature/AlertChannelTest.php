<?php

namespace Tests\Feature;

use App\Models\AlertChannel;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlertChannelTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = '123456:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';

    private const WEBHOOK_URL = 'https://hooks.example.com/services/T000/B000/secret';

    private User $user;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->team = Team::factory()->hasAttached($this->user)->create();
    }

    public function test_guests_cannot_reach_alert_channels(): void
    {
        $this->get('/alert-channels')->assertRedirect('/login');
        $this->post('/alert-channels', ['type' => 'email', 'email' => 'ops@example.com'])->assertRedirect('/login');
    }

    public function test_the_list_shows_only_the_teams_addresses(): void
    {
        AlertChannel::factory()->for($this->team)->create(['config' => ['email' => 'ours@example.com']]);
        AlertChannel::factory()->create(['config' => ['email' => 'theirs@example.com']]);

        $this->actingAs($this->user)->get('/alert-channels')
            ->assertOk()
            ->assertSee('ours@example.com')
            ->assertDontSee('theirs@example.com');
    }

    public function test_an_added_address_is_stored_encrypted(): void
    {
        $this->actingAs($this->user)
            ->post('/alert-channels', ['type' => 'email', 'email' => 'ops@example.com'])
            ->assertRedirect('/alert-channels');

        $this->assertSame(['email' => 'ops@example.com'], $this->team->alertChannels()->sole()->config);
        $this->assertStringNotContainsString('ops@', DB::table('alert_channels')->value('config'));
    }

    public function test_invalid_and_duplicate_addresses_are_rejected(): void
    {
        AlertChannel::factory()->for($this->team)->create(['config' => ['email' => 'ops@example.com']]);

        foreach (['', 'not-an-email', 'OPS@example.com'] as $email) {
            $this->actingAs($this->user)
                ->post('/alert-channels', ['type' => 'email', 'email' => $email])
                ->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('alert_channels', 1);
    }

    public function test_an_unknown_type_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->post('/alert-channels', ['type' => 'pigeon'])
            ->assertSessionHasErrors('type');
    }

    public function test_a_telegram_chat_is_added_after_a_test_message(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $this->actingAs($this->user)
            ->post('/alert-channels', $this->telegramInput())
            ->assertRedirect('/alert-channels');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/bot'.self::TOKEN.'/sendMessage'
            && $request['chat_id'] === '-1001234');
        $this->assertSame(
            ['bot_token' => self::TOKEN, 'chat_id' => '-1001234'],
            $this->team->alertChannels()->sole()->config,
        );
        $this->get('/alert-channels')->assertSee('Chat -1001234')->assertDontSee(self::TOKEN);
    }

    public function test_a_telegram_chat_is_not_added_when_the_test_message_fails(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)]);

        $this->actingAs($this->user)
            ->post('/alert-channels', $this->telegramInput())
            ->assertSessionHasErrors(['chat_id' => 'Telegram refused the message: Bad Request: chat not found']);

        $this->assertDatabaseEmpty('alert_channels');
        $this->assertSame('-1001234', session()->getOldInput('chat_id'));
        $this->assertNull(session()->getOldInput('bot_token'));
    }

    public function test_invalid_telegram_settings_are_rejected_without_contacting_telegram(): void
    {
        Http::fake();

        $this->actingAs($this->user)
            ->post('/alert-channels', $this->telegramInput(['bot_token' => '123456:abc/../getUpdates?x=aaaaaaaaaaaaaaaaaa']))
            ->assertSessionHasErrors('bot_token');
        $this->post('/alert-channels', $this->telegramInput(['chat_id' => 'my group']))
            ->assertSessionHasErrors('chat_id');

        Http::assertNothingSent();
    }

    public function test_a_webhook_is_added_after_a_test_message(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('ok')]);

        $this->actingAs($this->user)
            ->post('/alert-channels', ['type' => 'webhook', 'webhook_url' => self::WEBHOOK_URL])
            ->assertRedirect('/alert-channels');

        $channel = $this->team->alertChannels()->sole();
        $secret = $channel->config['signing_secret'];
        $this->assertSame(self::WEBHOOK_URL, $channel->config['webhook_url']);
        $this->assertMatchesRegularExpression('/^whsec_[A-Za-z0-9+\/]{43}=$/', $secret);
        $this->assertNotNull($channel->confirmed_at);
        Http::assertSent(fn (Request $request) => $request->url() === self::WEBHOOK_URL
            && $request->method() === 'POST'
            && str_contains($request['text'], 'will send alerts here')
            && $request->header('webhook-signature')[0] === $this->expectedSignature($secret, $request));

        // The secret is shown once, right after adding.
        $this->get('/alert-channels')->assertSee($secret)->assertSee('hooks.example.com')->assertDontSee('T000/B000');
        $this->get('/alert-channels')->assertDontSee($secret);
    }

    public function test_every_webhook_gets_its_own_secret(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('ok')]);

        $this->actingAs($this->user)->post('/alert-channels', ['type' => 'webhook', 'webhook_url' => self::WEBHOOK_URL.'1']);
        $this->post('/alert-channels', ['type' => 'webhook', 'webhook_url' => self::WEBHOOK_URL.'2']);

        $secrets = $this->team->alertChannels()->get()->map(fn (AlertChannel $channel) => $channel->config['signing_secret']);
        $this->assertCount(2, $secrets->unique());
    }

    public function test_a_webhook_is_not_added_when_the_test_message_fails(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('no_service', 404)]);

        $this->actingAs($this->user)
            ->post('/alert-channels', ['type' => 'webhook', 'webhook_url' => self::WEBHOOK_URL])
            ->assertSessionHasErrors(['webhook_url' => 'The webhook refused the message: status 404']);

        $this->assertDatabaseEmpty('alert_channels');
        $this->assertNull(session()->getOldInput('webhook_url'));
    }

    public function test_invalid_and_internal_webhook_urls_are_rejected_without_sending(): void
    {
        $this->fakeDns(['internal.test' => ['10.0.0.5']]);
        Http::fake();
        AlertChannel::factory()->webhook()->for($this->team)->create(['config' => ['webhook_url' => self::WEBHOOK_URL]]);

        foreach (['', 'not a url', 'http://hooks.example.com/plain-http', 'https://internal.test/hook', 'https://localhost/hook', self::WEBHOOK_URL] as $url) {
            $this->actingAs($this->user)
                ->post('/alert-channels', ['type' => 'webhook', 'webhook_url' => $url])
                ->assertSessionHasErrors('webhook_url');
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('alert_channels', 1);
    }

    public function test_only_team_members_can_remove_an_address(): void
    {
        $ours = AlertChannel::factory()->for($this->team)->create();
        $theirs = AlertChannel::factory()->create();

        $this->actingAs($this->user)->delete("/alert-channels/{$ours->id}")->assertRedirect('/alert-channels');
        $this->delete("/alert-channels/{$theirs->id}")->assertForbidden();

        $this->assertModelMissing($ours);
        $this->assertModelExists($theirs);
    }

    /**
     * Compute the signature as a Standard Webhooks receiver would.
     */
    private function expectedSignature(string $secret, Request $request): string
    {
        $content = $request->header('webhook-id')[0].'.'.$request->header('webhook-timestamp')[0].'.'.$request->body();

        return 'v1,'.base64_encode(hash_hmac('sha256', $content, base64_decode(substr($secret, 6)), true));
    }

    /**
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function telegramInput(array $override = []): array
    {
        return ['type' => 'telegram', 'bot_token' => self::TOKEN, 'chat_id' => '-1001234', ...$override];
    }
}
