<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('tickets',function(Blueprint $t){$t->unsignedTinyInteger('ticket_email_attempts')->default(0);$t->timestamp('ticket_email_next_retry_at')->nullable();$t->text('ticket_email_error')->nullable();$t->index(['emailed_at','ticket_email_next_retry_at']);}); }
 public function down():void { Schema::table('tickets',fn(Blueprint $t)=>$t->dropIndex(['emailed_at','ticket_email_next_retry_at'])); Schema::table('tickets',fn(Blueprint $t)=>$t->dropColumn(['ticket_email_attempts','ticket_email_next_retry_at','ticket_email_error'])); }
};
