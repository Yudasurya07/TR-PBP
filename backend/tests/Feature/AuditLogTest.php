<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    public function test_account_status_change_is_audited_and_visible_to_admin(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($admin);
        $users = (new User)->setTable('users');
        $accountId = ((int) $users->max('id_user')) + 1;
        $username = 'audit-'.Str::lower(Str::random(8));
        $users->create([
            'id_user' => $accountId,
            'username' => $username,
            'email' => $username.'@example.test',
            'password_hash' => 'never-export-this',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        $audit = (new AcademicRecord)->setTable('audit_log');
        $token = $this->tokenFor($admin);

        try {
            $this->withToken($token)->patchJson("/api/admin/accounts/{$accountId}", ['is_active' => false])->assertOk();
            $logs = $audit->where('entity', 'users')->where('entity_id', (string) $accountId)->get();
            $this->assertNotEmpty($logs);
            $this->assertSame(true, $logs->last()->before['is_active']);
            $this->assertSame(false, $logs->last()->after['is_active']);

            $this->withToken($token)->getJson('/api/admin/audit-logs')
                ->assertOk()
                ->assertJsonFragment(['actor' => $admin->username, 'entity_id' => (string) $accountId]);
        } finally {
            $audit->where('entity', 'users')->where('entity_id', (string) $accountId)->delete();
            $users->where('id_user', $accountId)->delete();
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
