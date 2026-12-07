<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrationClosedTest extends TestCase
{
    public function test_closed_registration_shows_closing_page_without_form(): void
    {
        config(['app.registration_open' => false, 'app.registration_mail_verified' => true]);
        $this->get('/daftar')->assertOk()->assertSee('Pendaftaran telah ditutup')->assertSee('Band Kotak')->assertDontSee('Ketentuan Wajib Peserta');
        $this->post('/daftar/lookup', ['type' => 'alumni', 'nim' => '1'])->assertNotFound();
    }
}
