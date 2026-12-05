<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends AcademicRecordApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('academic_user');
        $tickets = $this->collection('tiket_bantuan')
            ->where('id_user', $user->id_user)
            ->orderByDesc('id_tiket')
            ->limit(100)
            ->get();

        return response()->json(['tickets' => $this->withHistory($tickets)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'in:akun,akademik,pembayaran,teknis,lainnya'],
            'subjek' => ['required', 'string', 'min:4', 'max:120'],
            'pesan' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $user = $request->attributes->get('academic_user');
        $tickets = $this->collection('tiket_bantuan');
        $ticket = $tickets->create([
            'id_tiket' => ((int) $tickets->max('id_tiket')) + 1,
            'id_user' => $user->id_user,
            'role' => $user->role,
            'kategori' => $validated['kategori'],
            'subjek' => trim($validated['subjek']),
            'pesan' => trim($validated['pesan']),
            'status' => 'open',
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
        $this->addHistory($ticket, $user, $ticket->pesan, 'open');

        return response()->json([
            'message' => 'Tiket bantuan berhasil dikirim.',
            'ticket' => $this->withHistory(collect([$ticket]))->first(),
        ], 201);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['sometimes', 'in:all,open,in_progress,resolved']])['status'] ?? 'all';
        $query = $this->collection('tiket_bantuan')->orderByDesc('updated_at')->limit(200);
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $tickets = $query->get();
        $users = $this->collection('users')->whereIn('id_user', $tickets->pluck('id_user')->unique()->all())->get()->keyBy('id_user');

        return response()->json([
            'tickets' => $this->withHistory($tickets)->map(function (array $ticket) use ($users) {
                $user = $users->get($ticket['id_user']);

                return [...$ticket, 'username' => $user?->username, 'email' => $user?->email];
            })->values(),
        ]);
    }

    public function reply(Request $request, int $ticketId): JsonResponse
    {
        $validated = $request->validate([
            'pesan' => ['required', 'string', 'min:2', 'max:2000'],
            'status' => ['required', 'in:open,in_progress,resolved'],
        ]);
        $ticket = $this->collection('tiket_bantuan')->where('id_tiket', $ticketId)->firstOrFail();
        $user = $request->attributes->get('academic_user');
        $ticket->status = $validated['status'];
        $ticket->updated_at = now()->toDateTimeString();
        $ticket->save();
        $this->addHistory($ticket, $user, trim($validated['pesan']), $ticket->status);

        return response()->json([
            'message' => 'Tindak lanjut tiket berhasil disimpan.',
            'ticket' => $this->withHistory(collect([$ticket]))->first(),
        ]);
    }

    private function withHistory($tickets)
    {
        $ids = $tickets->pluck('id_tiket')->all();
        $history = $ids === []
            ? collect()
            : $this->collection('riwayat_tiket')->whereIn('id_tiket', $ids)->orderBy('created_at')->get();
        $actors = $this->collection('users')->whereIn('id_user', $history->pluck('id_user')->unique()->all())->get()->keyBy('id_user');
        $historyByTicket = $history->groupBy('id_tiket');

        return $tickets->map(function (AcademicRecord $ticket) use ($historyByTicket, $actors) {
            return [
                ...$ticket->toArray(),
                'history' => ($historyByTicket->get($ticket->id_tiket) ?? collect())->map(function (AcademicRecord $event) use ($actors) {
                    return [
                        ...$event->toArray(),
                        'username' => $actors->get($event->id_user)?->username,
                    ];
                })->values(),
            ];
        })->values();
    }

    private function addHistory(AcademicRecord $ticket, User $user, string $message, string $status): void
    {
        $history = $this->collection('riwayat_tiket');
        $history->create([
            'id_riwayat' => ((int) $history->max('id_riwayat')) + 1,
            'id_tiket' => $ticket->id_tiket,
            'id_user' => $user->id_user,
            'pesan' => $message,
            'status' => $status,
            'created_at' => now()->toDateTimeString(),
        ]);
    }
}
