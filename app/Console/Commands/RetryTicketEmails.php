<?php
namespace App\Console\Commands;
use App\Jobs\SendTicketEmail;
use App\Models\Ticket;
use Illuminate\Console\Command;
class RetryTicketEmails extends Command {
 protected $signature='tickets:retry-email';
 public function handle():int {
  Ticket::whereNull('emailed_at')->where('ticket_email_attempts','<',5)->whereNotNull('ticket_email_next_retry_at')->where('ticket_email_next_retry_at','<=',now())->pluck('id')->each(fn($id)=>SendTicketEmail::dispatch($id)->onConnection('database')->onQueue('ticket-email'));
  return self::SUCCESS;
 }
}
