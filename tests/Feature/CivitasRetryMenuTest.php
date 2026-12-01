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
}
