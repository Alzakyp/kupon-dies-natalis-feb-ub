<?php

namespace Tests\Feature;

use App\Jobs\SendCampaignEmail;
use App\Models\CampaignRecipient;
use App\Services\CampaignDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class CampaignInterruptedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('campaign_controls')->where('id', 1)->update(['running' => true]);
    }

    private function recipient(string $status, array $attributes = []): CampaignRecipient
    {
        $recipient = CampaignRecipient::create($attributes + ['email' => uniqid('r', true).'@example.com', 'status' => $status]);
        if ($status === 'sending') {
            DB::table('campaign_attempts')->insert(['campaign_recipient_id' => $recipient->id, 'status' => 'sending', 'attempted_at' => $recipient->attempted_at ?? now()]);
        }

        return $recipient;
    }

    public function test_stale_sending_recipients_are_released_without_being_resent(): void
    {
        Queue::fake();
        $stuck = collect(range(1, 50))->map(fn () => $this->recipient('sending', ['attempts' => 1, 'attempted_at' => now()->subMinutes(6)]));
        $draft = $this->recipient('draft');

        app(CampaignDelivery::class)->dispatchBatch();

        Queue::assertPushed(SendCampaignEmail::class, 1);
        Queue::assertPushed(SendCampaignEmail::class, fn ($job) => $job->recipientId === $draft->id);
        $this->assertSame(50, CampaignRecipient::where('status', 'interrupted')->count());
        $this->assertSame(50, DB::table('campaign_attempts')->where('status', 'interrupted')->count());
        $this->assertNotNull($stuck->first()->fresh()->last_error);
    }

    public function test_stale_sending_recipients_are_released_while_paused(): void
    {
        DB::table('campaign_controls')->where('id', 1)->update(['running' => false]);
        $stuck = $this->recipient('sending', ['attempted_at' => now()->subMinutes(6)]);

        app(CampaignDelivery::class)->dispatchBatch();

        $this->assertSame('interrupted', $stuck->fresh()->status);
    }

    public function test_recent_sending_recipient_is_left_alone(): void
    {
        Queue::fake();
        $active = $this->recipient('sending', ['attempted_at' => now()->subMinute()]);

        app(CampaignDelivery::class)->dispatchBatch();

        $this->assertSame('sending', $active->fresh()->status);
    }

    public function test_job_timeout_marks_sending_recipient_interrupted(): void
    {
        $recipient = $this->recipient('sending');

        (new SendCampaignEmail($recipient->id))->failed(new TimeoutExceededException('timeout'));

        $this->assertSame('interrupted', $recipient->fresh()->status);
        $this->assertDatabaseHas('campaign_attempts', ['campaign_recipient_id' => $recipient->id, 'status' => 'interrupted']);
    }

    public function test_job_killed_before_sending_returns_recipient_to_draft(): void
    {
        $recipient = $this->recipient('queued');

        (new SendCampaignEmail($recipient->id))->failed(new TimeoutExceededException('timeout'));

        $this->assertSame('draft', $recipient->fresh()->status);
    }

    public function test_job_failure_does_not_override_a_finished_send(): void
    {
        $recipient = $this->recipient('sent');

        (new SendCampaignEmail($recipient->id))->failed(new TimeoutExceededException('timeout'));

        $this->assertSame('sent', $recipient->fresh()->status);
    }

    public function test_smtp_response_timeout_is_not_retried(): void
    {
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('Connection to "smtp.gmail.com:587" timed out.'));
        $recipient = $this->recipient('queued');

        app(CampaignDelivery::class)->send($recipient->id);

        $this->assertSame('interrupted', $recipient->fresh()->status);
        $this->assertNull($recipient->fresh()->retry_at);
        $this->assertDatabaseHas('campaign_attempts', ['campaign_recipient_id' => $recipient->id, 'status' => 'interrupted']);
    }

    public function test_hanging_smtp_server_times_out_and_is_marked_interrupted(): void
    {
        // Accepts the connection but never sends a greeting.
        $server = stream_socket_server('tcp://127.0.0.1:0');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.url' => null, 'mail.mailers.smtp.scheme' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1), 'mail.mailers.smtp.timeout' => 1]);
        Mail::purge('smtp');
        $recipient = $this->recipient('queued');

        app(CampaignDelivery::class)->send($recipient->id);
        fclose($server);

        $this->assertSame('interrupted', $recipient->fresh()->status);
    }

    public function test_smtp_connection_failure_is_still_retried(): void
    {
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('Connection could not be established with host "smtp.gmail.com:587": Connection timed out'));
        $recipient = $this->recipient('queued');

        app(CampaignDelivery::class)->send($recipient->id);

        $this->assertSame('failed', $recipient->fresh()->status);
        $this->assertNotNull($recipient->fresh()->retry_at);
    }

    public function test_smtp_times_out_before_the_job_and_the_job_before_queue_retry(): void
    {
        $smtp = Mail::mailer('smtp')->getSymfonyTransport()->getStream()->getTimeout();
        $job = (new SendCampaignEmail(1))->timeout;

        $this->assertLessThan($job, $smtp);
        $this->assertLessThan(config('queue.connections.database.retry_after'), $job);
    }

    public function test_dashboard_lists_interrupted_recipients_for_review(): void
    {
        $this->recipient('interrupted', ['name' => 'Penerima Terputus']);
        $this->recipient('draft', ['name' => 'Penerima Menunggu']);

        $this->withSession(['monitoring_authenticated' => true])
            ->get('/monitoring/campaign?status=interrupted')
            ->assertOk()
            ->assertSee('Penerima Terputus')
            ->assertDontSee('Penerima Menunggu')
            ->assertSee('Perlu Ditinjau');
        $this->withSession(['monitoring_authenticated' => true])
            ->getJson('/monitoring/campaign/stats')
            ->assertJson(['interrupted' => 1, 'remaining' => 1]);
    }
}
