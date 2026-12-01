<?php
namespace App\Console\Commands;
use App\Models\Ticket;
use App\Services\RegistrationService;
use Illuminate\Console\Command;
class RetryExpiredCivitasTickets extends Command
{
    protected $signature = 'tickets:retry-expired-civitas';
    protected $description = 'Retry unsent tickets for the eight approved Civitas recipients';
    public function handle(RegistrationService $service): int
    {
        $emails = ['ratna.syifaun@ub.ac.id','ida_triastuti@ub.ac.id','wijaya@ub.ac.id','erham@ub.ac.id','lutfifer@ub.ac.id','asrikartini@ub.ac.id','rudiansahwahyu@ub.ac.id','dodikkurniawan@ub.ac.id'];
        foreach (Ticket::whereIn('email', $emails)->whereNotNull('otp_bypassed_at')->whereNull('emailed_at')->get() as $ticket) {
            if (\App\Models\EmailDeliveryLog::where('ticket_id', $ticket->id)->where('created_at', '>', now()->subDay())->where('status', 'failed')->count() >= 4) continue;
            try {
                $service->sendTicket($ticket);
                $this->info('Sent ticket '.$ticket->id);
            } catch (\Throwable $e) {
                report($e);
                $this->error('Failed ticket '.$ticket->id);
            }
        }
        return self::SUCCESS;
    }
}
