<?php
namespace Tests\Feature;
use App\Models\Batch;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PublicTicketCheckTest extends TestCase {
 use RefreshDatabase;
 public function test_check_in_requires_password_and_marks_ticket_once(): void {
  $t=Ticket::create(['number'=>'FEB65-SCAN','barcode'=>str_repeat('s',48),'email'=>'scan@example.com','phone'=>'6281212345679']);
  $this->post('/cek-tiket/check-in',['barcode'=>$t->barcode])->assertRedirect('/cek-tiket');
  $this->post('/cek-tiket/login',['password'=>'febub2026'])->assertRedirect('/cek-tiket');
  $this->post('/cek-tiket',['barcode'=>$t->barcode])->assertSee('Tiket berhasil dipindai');
  $this->assertNotNull($t->fresh()->checked_in_at);
  $this->post('/cek-tiket',['barcode'=>$t->barcode])->assertSee('Tiket sudah dipindai sebelumnya.');
 }
 public function test_scanner_heartbeat_reports_session_state(): void {
  $this->get('/cek-tiket/heartbeat')->assertOk()->assertJson(['authenticated'=>false]);
  $this->withSession(['scanner_authenticated_at'=>now()->timestamp])->get('/cek-tiket/heartbeat')->assertOk()->assertJson(['authenticated'=>true]);
 }
 public function test_public_ticket_check_is_read_only(): void {
  $b=Batch::create(['name'=>'Check','active'=>true,'expires_at'=>now()->addDay()]);
  $c=$b->coupons()->create(['code'=>'CHECK-1']);
  $t=Ticket::create(['number'=>'FEB65-CHECK','barcode'=>str_repeat('q',48),'email'=>'check@example.com','phone'=>'6281212345678','coupon_id'=>$c->id]);
  $this->get('/cek-tiket')->assertOk()->assertSee('Password petugas')->assertDontSee('id="public-ticket-barcode"', false);
  $this->post('/cek-tiket/login',['password'=>'febub2026'])->assertRedirect('/cek-tiket');
  $this->post('/cek-tiket',['barcode'=>$t->barcode])->assertOk()->assertSee('check@example.com')->assertSee('Mahasiswa Aktif')->assertDontSee('FEB65-CHECK');
  $this->assertNotNull($t->fresh()->checked_in_at);
 }
}
