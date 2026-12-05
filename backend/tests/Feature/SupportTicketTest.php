<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class SupportTicketTest extends TestCase
{
    public function test_user_can_open_ticket_and_admin_can_record_a_reply_and_status(): void
    {
        $student = (new User)->where('role', 'mahasiswa')->where('is_active', true)->first();
        $lecturer = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($student);
        $this->assertNotNull($lecturer);
        $this->assertNotNull($admin);
        $tickets = (new AcademicRecord)->setTable('tiket_bantuan');
        $history = (new AcademicRecord)->setTable('riwayat_tiket');
        $studentToken = $this->tokenFor($student);
        $adminToken = $this->tokenFor($admin);
        $ticketId = null;

        try {
            $created = $this->withToken($studentToken)->postJson('/api/support/tickets', [
                'kategori' => 'akademik',
                'subjek' => 'Pertanyaan alur KRS',
                'pesan' => 'Saya perlu bantuan untuk memahami status pengajuan KRS.',
            ])->assertCreated()
                ->assertJsonPath('ticket.status', 'open');
            $ticketId = $created->json('ticket.id_tiket');

            $studentTickets = $this->withToken($studentToken)->getJson('/api/support/tickets')
                ->assertOk()
                ->json('tickets');
            $studentTicket = collect($studentTickets)->firstWhere('id_tiket', $ticketId);
            $this->assertNotNull($studentTicket);
            $this->assertSame('Saya perlu bantuan untuk memahami status pengajuan KRS.', $studentTicket['history'][0]['pesan']);
            $otherUserTickets = $this->withToken($this->tokenFor($lecturer))->getJson('/api/support/tickets')->assertOk()->json('tickets');
            $this->assertNull(collect($otherUserTickets)->firstWhere('id_tiket', $ticketId));
            $this->withToken($this->tokenFor($student))->getJson('/api/admin/support/tickets')->assertForbidden();
            $this->withToken($adminToken)->postJson("/api/admin/support/tickets/{$ticketId}/reply", [
                'pesan' => 'Silakan periksa menu Ambil mata kuliah pada periode aktif.',
                'status' => 'resolved',
            ])->assertOk()
                ->assertJsonPath('ticket.status', 'resolved');
            $adminTickets = $this->withToken($adminToken)->getJson('/api/admin/support/tickets')
                ->assertOk()
                ->json('tickets');
            $adminTicket = collect($adminTickets)->firstWhere('id_tiket', $ticketId);
            $this->assertNotNull($adminTicket);
            $this->assertSame('resolved', $adminTicket['history'][1]['status']);
        } finally {
            if ($ticketId !== null) {
                $history->where('id_tiket', $ticketId)->delete();
                $tickets->where('id_tiket', $ticketId)->delete();
            }
        }
    }

    private function tokenFor(User $user): string
    {
        return Crypt::encryptString(json_encode([
            'id_user' => $user->id_user,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));
    }
}
