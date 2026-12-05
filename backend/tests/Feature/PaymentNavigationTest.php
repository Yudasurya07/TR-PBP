<?php

namespace Tests\Feature;

use Illuminate\Support\HtmlString;
use Tests\TestCase;

class PaymentNavigationTest extends TestCase
{
    public function test_student_payment_navigation_links_to_student_sections(): void
    {
        request()->attributes->set('academic_user', (object) ['role' => 'mahasiswa']);

        $html = view('layouts.payments', [
            'title' => 'Pembayaran',
            'slot' => new HtmlString(''),
        ])->render();

        $this->assertStringContainsString('aria-label="Navigasi mahasiswa"', $html);
        $this->assertStringContainsString('href="/?page=leave"', $html);
        $this->assertStringContainsString('href="/?page=profile"', $html);
        $this->assertStringContainsString('href="/?page=billing"', $html);
    }

    public function test_admin_payment_navigation_links_to_admin_sections(): void
    {
        request()->attributes->set('academic_user', (object) ['role' => 'admin']);

        $html = view('layouts.payments', [
            'title' => 'Pembayaran',
            'slot' => new HtmlString(''),
        ])->render();

        $this->assertStringContainsString('aria-label="Navigasi admin"', $html);
        $this->assertStringContainsString('href="/?section=profile"', $html);
        $this->assertStringContainsString('href="/?section=accounts"', $html);
        $this->assertStringContainsString('href="/?section=overview"', $html);
    }

    public function test_payment_navigation_supports_horizontal_scroll_on_small_screens(): void
    {
        $html = file_get_contents(resource_path('views/layouts/payments.blade.php'));

        $this->assertIsString($html);
        $this->assertStringContainsString('.payment-subnav-inner{', $html);
        $this->assertStringContainsString('overflow-x:auto', $html);
        $this->assertStringContainsString('@media(max-width:520px)', $html);
    }
}
