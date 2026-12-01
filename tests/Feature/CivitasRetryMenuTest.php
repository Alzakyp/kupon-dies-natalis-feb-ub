<?php
namespace Tests\Feature;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
class CivitasRetryMenuTest extends TestCase {
 use RefreshDatabase;
 public function test_menu_only_lists_unsent_civitas_with_staff_ub_email():void {
  foreach (['staff@ub.ac.id','student@student.ub.ac.id'] as $i=>$email) Ticket::create(['number'=>"R$i",'barcode'=>"R$i",'email'=>$email,'phone'=>"628123456789$i",'registration_type'=>'civitas_ub']);
  $this->get('/monitoring/civitas/retry')->assertForbidden();
  $this->withSession(['monitoring_authenticated'=>true])->get('/monitoring/civitas/retry')->assertOk()->assertSee('staff@ub.ac.id')->assertDontSee('student@student.ub.ac.id');
  Queue::fake();
  $this->post('/monitoring/civitas/retry',['ticket_id'=>Ticket::where('email','student@student.ub.ac.id')->value('id')])->assertNotFound();
  Queue::assertNothingPushed();
 }
 public function test_list_shows_delivery_status_and_handles_ticket_sent_meanwhile():void {
  $ticket=Ticket::create(['number'=>'S1','barcode'=>'S1','email'=>'staff@ub.ac.id','phone'=>'6281234567800','registration_type'=>'civitas_ub','ticket_email_attempts'=>2,'ticket_email_next_retry_at'=>now()->addMinutes(5)]);
  $staff=$this->withSession(['monitoring_authenticated'=>true]);
  $staff->get('/monitoring/civitas/retry')->assertSee('Menunggu kirim')->assertSee('2 kali dicoba');
  $ticket->update(['ticket_email_next_retry_at'=>null]);
  $staff->get('/monitoring/civitas/retry')->assertSee('Perlu kirim manual');
  $ticket->update(['emailed_at'=>now()]);
  Queue::fake();
  $staff->post('/monitoring/civitas/retry',['ticket_id'=>$ticket->id])->assertRedirect()->assertSessionHas('success','Tiket ini sudah terkirim.');
  Queue::assertNothingPushed();
  $staff->get('/monitoring/civitas/retry')->assertSee('Semua tiket sudah terkirim');
 }
}
