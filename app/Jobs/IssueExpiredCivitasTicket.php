<?php
namespace App\Jobs;
use App\Models\PendingRegistration;
use App\Services\RegistrationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class IssueExpiredCivitasTicket implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public function __construct(public int $pendingId) {}
    public function handle(RegistrationService $service): void
    {
        if (!PendingRegistration::whereKey($this->pendingId)->exists()) return;
        $ticket = $service->complete($this->pendingId, '', true);
        $service->sendTicket($ticket);
    }
}
