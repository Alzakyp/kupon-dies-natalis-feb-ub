<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmail;
use App\Models\PendingRegistration;
use App\Models\Ticket;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class TicketEmailRetryTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['civitas_ub'])]
    #[TestWith(['alumni'])]
    public function test_success_page_says_ticket_is_still_being_sent(string $type): void
    {
        config(['app.registration_open' => true, 'app.registration_mail_verified' => true]);
        Queue::fake();
        $pending = $this->pending($type);

        $this->withSession(['registration_pending' => $pending->id])->post('/daftar', ['otp' => '123456'])
            ->assertOk()
            ->assertSee('sedang dikirim ke')
            ->assertDontSee('telah dikirim ke')
            ->assertDontSee('belum berhasil dikirim');

        Queue::assertPushed(SendTicketEmail::class, 1);
    }

    public function test_new_ticket_is_picked_up_even_if_its_first_job_is_lost(): void
    {
        Queue::fake();
        $ticket = app(RegistrationService::class)->complete($this->pending()->id, '123456');

        $this->artisan('tickets:retry-email')->assertSuccessful();

        Queue::assertPushed(SendTicketEmail::class, fn ($job) => $job->ticketId === $ticket->id);
    }

    public function test_scheduler_does_not_stack_jobs_for_a_ticket_already_queued(): void
    {
        Queue::fake();
        app(RegistrationService::class)->complete($this->pending()->id, '123456');

        $this->artisan('tickets:retry-email')->assertSuccessful();
        $this->artisan('tickets:retry-email')->assertSuccessful();

        Queue::assertPushed(SendTicketEmail::class, 1);
    }

    #[TestWith([0, true])]
    #[TestWith([4, false])]
    public function test_retry_is_scheduled_before_smtp_is_contacted(int $previousAttempts, bool $retryable): void
    {
        $ticket = app(RegistrationService::class)->complete($this->pending()->id, '123456');
        $ticket->update(['ticket_email_attempts' => $previousAttempts]);
        $duringSend = false;
        // State seen while sending is what remains if the worker is killed mid-send.
        Mail::shouldReceive('to->send')->once()->andReturnUsing(function () use ($ticket, &$duringSend) {
            $duringSend = $ticket->fresh()->ticket_email_next_retry_at;
            throw new RuntimeException('SMTP timeout');
        });

        SendTicketEmail::dispatchSync($ticket->id);

        $this->assertSame($retryable, (bool) $duringSend?->isFuture());
        $this->assertSame($retryable, (bool) $ticket->fresh()->ticket_email_next_retry_at);
    }

    private function pending(string $type = 'civitas_ub'): PendingRegistration
    {
        return PendingRegistration::create([
            'email' => 'uji@ub.ac.id', 'phone' => '6281234567890', 'registration_type' => $type,
            'nim' => $type === 'alumni' ? '000999' : null,
            'manual_identity' => ['name' => 'Uji', 'unit' => 'FEB UB', 'study_program' => 'Akuntansi'],
            'otp_hash' => Hash::make('123456'), 'otp_expires_at' => now()->addMinutes(10), 'otp_sent_at' => now(),
        ]);
    }
}
