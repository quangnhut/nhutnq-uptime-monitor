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
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function telegramInput(array $override = []): array
    {
        return ['type' => 'telegram', 'bot_token' => self::TOKEN, 'chat_id' => '-1001234', ...$override];
    }
}
