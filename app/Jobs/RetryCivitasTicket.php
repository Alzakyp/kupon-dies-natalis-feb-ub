<?php
namespace App\Jobs;
use App\Models\Ticket;
use App\Services\RegistrationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class RetryCivitasTicket implements ShouldQueue {
 use Queueable; public int $tries=1;
 public function __construct(public int $ticketId) {}
 public function handle(RegistrationService $service):void {
  $ticket=Ticket::whereKey($this->ticketId)->where('registration_type','civitas_ub')->where('email','like','%@ub.ac.id')->whereNull('emailed_at')->first();
  if($ticket) $service->sendTicket($ticket);
 }
}
