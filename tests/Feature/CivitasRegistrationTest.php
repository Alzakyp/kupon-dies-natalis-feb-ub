<?php
namespace Tests\Feature;
use App\Mail\RegistrationOtp;
use App\Mail\TicketIssued;
use App\Models\PendingRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;
class CivitasRegistrationTest extends TestCase { use RefreshDatabase;
 public function test_existing_civitas_pending_is_resumed():void {
  config(['app.registration_open'=>true,'app.registration_mail_verified'=>true]); Mail::fake();
  $data=['name'=>'Civitas Pending','unit'=>'FEB UB','email'=>'pending@ub.ac.id','phone'=>'081234567898'];
  $this->post('/daftar/civitas/otp',$data)->assertRedirect('/daftar');
  $pending=PendingRegistration::first(); $pending->update(['otp_expires_at'=>now()->subMinute(),'otp_sent_at'=>now()->subMinutes(2)]);
  $this->post('/daftar/civitas/otp',$data)->assertRedirect('/daftar')->assertSessionHas('registration_pending',$pending->id);
  Mail::assertSent(RegistrationOtp::class,2);
 }
 public function test_civitas_requires_ub_email_and_receives_ticket_without_qr():void {
  config(['app.registration_open'=>true,'app.registration_mail_verified'=>true]);
  Mail::fake();
  $this->post('/daftar/civitas/otp',['name'=>'Civitas Uji','unit'=>'FEB UB','email'=>'uji@gmail.com','phone'=>'081234567899'])->assertSessionHasErrors('email');
  $this->post('/daftar/civitas/otp',['name'=>'Civitas Uji','unit'=>'FEB UB','email'=>'uji@student.ub.ac.id','phone'=>'081234567899'])->assertRedirect('/daftar');
  Mail::assertSent(RegistrationOtp::class);
  $pending=PendingRegistration::first(); $pending->update(['otp_hash'=>Hash::make('123456')]);
  $response=$this->withSession(['registration_pending'=>$pending->id])->post('/daftar',['otp'=>'123456']);
  $response->assertOk()->assertSee('Pendaftaran Civitas UB berhasil');
  $this->assertSame('FEB UB', \App\Models\Ticket::first()->manual_identity['unit']);
  \App\Jobs\SendTicketEmail::dispatchSync(\App\Models\Ticket::first()->id);
  Mail::assertSent(TicketIssued::class,fn($mail)=>$mail->ticket->registration_type==='civitas_ub' && $mail->render() && !str_contains($mail->render(),'ticket-qr.png'));
  $this->assertDatabaseHas('tickets',['email'=>'uji@student.ub.ac.id','registration_type'=>'civitas_ub','nim'=>null]);
 }
}
