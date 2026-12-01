<?php
namespace App\Jobs;
use App\Models\Ticket;
use App\Services\RegistrationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class SendTicketEmail implements ShouldQueue, ShouldBeUnique {
 use Queueable;
 public int $tries=1;
 public int $uniqueFor=300;
 public function __construct(public int $ticketId) {}
 public function uniqueId():string { return (string) $this->ticketId; }
 public function handle(RegistrationService $service):void {
  $ticket=Ticket::whereKey($this->ticketId)->whereNull('emailed_at')->first();
  if(!$ticket) return;
  if($ticket->ticket_email_attempts>=5 || $ticket->ticket_email_next_retry_at?->isFuture()) return;
  try { $service->sendTicket($ticket); }
  catch(\Throwable $e) { report($e); }
 }
}
