<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtp;
use App\Mail\TicketIssued;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Ticket;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MailTemplateTest extends TestCase
{
    use RefreshDatabase;
    #[TestWith(['civitas_ub', 3])]
    #[TestWith(['active_student', 2])]
    #[TestWith([null, 1])]
    public function test_email_images_travel_inside_the_message(?string $type, int $images): void
    {
        $mail = $type
            ? new TicketIssued(Ticket::create(['number' => 'FEB65-IMG', 'barcode' => 'img', 'email' => 'img@ub.ac.id', 'phone' => '6281234567801', 'registration_type' => $type]))
            : new RegistrationOtp('123456');

        $message = Mail::to('img@ub.ac.id')->send($mail)->getOriginalMessage();

        preg_match_all('/<img[^>]+src="([^"]+)"/', $message->getHtmlBody(), $sources);
        $this->assertCount($images, $sources[1]);
        foreach ($sources[1] as $source) $this->assertStringStartsWith('cid:', $source);
        $this->assertCount($images, $message->getAttachments());
        $this->assertLessThan(450_000, strlen($message->toString()));
    }

    public function test_otp_and_ticket_keep_content_with_branded_email_layout(): void
    {
        $otp = (new RegistrationOtp('123456'))->render();
        $this->assertStringContainsString('123456', $otp);
        $this->assertStringContainsString('10 menit', $otp);
        $this->assertStringContainsString('Lustrum XIII', $otp);
        $this->assertStringContainsString('max-width:600px', $otp);

        $ticket = new Ticket(['number' => 'FEB65-TEST', 'email' => 'test@example.com', 'barcode' => str_repeat('a', 48)]);
        $html = (new TicketIssued($ticket))->render();
        $this->assertStringContainsString('FEB65-TEST', $html);
        $this->assertStringContainsString('Lapangan Rektorat UB', $html);
        $this->assertStringContainsString('05.30 WIB', $html);
        $success = file_get_contents(resource_path('views/registration/success.blade.php'));
        foreach (['30 November–4 Desember 2026', '08.00–15.00 WIB', 'Ruang Tata Usaha', 'Security Command Center', 'Ruang Kemahasiswaan'] as $instruction) {
            $this->assertStringContainsString($instruction, $success);
            $this->assertStringContainsString($instruction, $html);
        }
        $this->assertStringContainsString('Lustrum XIII', $html);
        $this->assertStringContainsString(str_repeat('a', 48), $html);
    }
}
