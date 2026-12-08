<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EventCheckerController extends Controller
{
    private function findEvent(string $identifier): ?Event
    {
        if (ctype_digit($identifier)) {
            return Event::with(['category', 'organizer', 'presales'])
                ->where('event_id', (int) $identifier)
                ->first();
        }

        return Event::with(['category', 'organizer', 'presales'])
            ->where('slug', $identifier)
            ->first();
    }

    private function canManageEvent(User $user, Event $event): bool
    {
        return (int) $user->role_id === 1 || (int) $event->organizer_id === (int) $user->user_id;
    }

    public function index(Request $request, string $eventId)
    {
        $event = $this->findEvent($eventId);
        if (!$event) {
            return response()->json(['message' => 'Acara tidak ditemukan.'], 404);
        }

        if (!$this->canManageEvent($request->user(), $event)) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat mengelola checker untuk acara milik Anda.',
            ], 403);
        }

        $checkers = $event->checkers()
            ->select('users.user_id', 'users.name', 'users.email', 'users.role_id')
            ->get();

        return response()->json([
            'event' => [
                'event_id' => $event->event_id,
                'title' => $event->title,
                'slug' => $event->slug,
                'event_datetime' => $event->event_datetime,
            ],
            'checkers' => $checkers,
        ]);
    }

    public function store(Request $request, string $eventId)
    {
        $event = $this->findEvent($eventId);
        if (!$event) {
            return response()->json(['message' => 'Acara tidak ditemukan.'], 404);
        }

        if (!$this->canManageEvent($request->user(), $event)) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat menambahkan checker untuk acara milik Anda.',
            ], 403);
        }

        $request->validate([
            'email' => 'required|email|max:100',
            'name' => 'nullable|string|max:100',
            'password' => 'nullable|string|min:8|max:100',
        ]);

        $existingUser = User::where('email', $request->email)->first();

        if ($existingUser) {
            if ((int) $existingUser->role_id !== 4) {
                return response()->json([
                    'message' => 'Email tersebut sudah terdaftar dengan role lain (bukan Checker). Gunakan email baru untuk akun Checker.',
                ], 422);
            }

            $checker = $existingUser;
        } else {
            if (!$request->filled('name') || !$request->filled('password')) {
                return response()->json([
                    'message' => 'Email belum terdaftar. Isi Nama dan Password (min. 8 karakter) untuk membuat akun Checker baru.',
                ], 422);
            }

            $checker = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role_id' => 4,
            ]);
        }

        $alreadyAssigned = $event->checkers()
            ->where('users.user_id', $checker->user_id)
            ->exists();

        if ($alreadyAssigned) {
            return response()->json([
                'message' => 'Akun checker ini sudah ditugaskan pada acara tersebut.',
            ], 422);
        }

        $event->checkers()->attach($checker->user_id);

        return response()->json([
            'message' => $existingUser
                ? 'Akun checker berhasil ditugaskan ke acara ini.'
                : 'Akun checker baru berhasil dibuat dan ditugaskan ke acara ini.',
            'checker' => [
                'user_id' => $checker->user_id,
                'name' => $checker->name,
                'email' => $checker->email,
                'role_id' => $checker->role_id,
            ],
        ], 201);
    }

    public function destroy(Request $request, string $eventId, string $userId)
    {
        $event = $this->findEvent($eventId);
        if (!$event) {
            return response()->json(['message' => 'Acara tidak ditemukan.'], 404);
        }

        if (!$this->canManageEvent($request->user(), $event)) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat menghapus checker acara milik Anda.',
            ], 403);
        }

        $event->checkers()->detach((int) $userId);

        return response()->json(['message' => 'Penugasan checker berhasil dicabut dari acara ini.']);
    }

    public function myEvents(Request $request)
    {
        $user = $request->user();

        // Hitung total tiket dan jumlah check-in dalam 1 query tanpa N+1
        $events = $user->checkedEvents()
            ->with(['category', 'organizer', 'presales'])
            ->addSelect([
                'total_tickets_count' => Ticket::selectRaw('COUNT(*)')
                    ->join('registrations', 'tickets.registration_id', '=', 'registrations.registration_id')
                    ->whereColumn('registrations.event_id', 'events.event_id'),
                'checked_in_tickets_count' => Attendance::selectRaw('COUNT(*)')
                    ->join('tickets', 'attendances.ticket_id', '=', 'tickets.ticket_id')
                    ->join('registrations', 'tickets.registration_id', '=', 'registrations.registration_id')
                    ->whereColumn('registrations.event_id', 'events.event_id'),
            ])
            ->orderBy('event_datetime')
            ->get()
            ->map(function ($event) {
                return [
                    'event_id' => $event->event_id,
                    'title' => $event->title,
                    'slug' => $event->slug,
                    'poster_url' => $event->poster_url,
                    'event_datetime' => $event->event_datetime,
                    'quota' => $event->quota,
                    'status' => $event->status,
                    'category_name' => $event->category?->category_name,
                    'organizer_name' => $event->organizer?->name,
                    'total_tickets' => (int) ($event->total_tickets_count ?? 0),
                    'checked_in_count' => (int) ($event->checked_in_tickets_count ?? 0),
                ];
            });

        return response()->json($events);
    }

    public function eventStats(Request $request, string $identifier)
    {
        $event = $this->findEvent($identifier);
        if (!$event) {
            return response()->json(['message' => 'Acara tidak ditemukan.'], 404);
        }

        $user = $request->user();
        $isAssignedChecker = $event->checkers()->where('users.user_id', $user->user_id)->exists();

        if ((int) $user->role_id === 4 && !$isAssignedChecker) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak ditugaskan sebagai checker untuk acara ini.',
            ], 403);
        }

        if ((int) $user->role_id === 2 && (int) $event->organizer_id !== (int) $user->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Ini bukan acara milik Anda.',
            ], 403);
        }

        $totalTickets = Ticket::whereHas('registration', function ($q) use ($event) {
            $q->where('event_id', $event->event_id);
        })->count();

        $attendances = Attendance::with(['ticket.registration.user'])
            ->whereHas('ticket.registration', function ($q) use ($event) {
                $q->where('event_id', $event->event_id);
            })
            ->orderByDesc('checked_in_at')
            ->get();

        $checkedInCount = $attendances->count();

        return response()->json([
            'event' => [
                'event_id' => $event->event_id,
                'title' => $event->title,
                'slug' => $event->slug,
                'event_datetime' => $event->event_datetime,
                'quota' => $event->quota,
                'status' => $event->status,
                'category_name' => $event->category?->category_name,
                'organizer_name' => $event->organizer?->name,
            ],
            'stats' => [
                'total_tickets' => $totalTickets,
                'checked_in_count' => $checkedInCount,
                'not_checked_in_count' => max(0, $totalTickets - $checkedInCount),
                'attendance_rate' => $totalTickets > 0
                    ? round(($checkedInCount / $totalTickets) * 100, 1)
                    : 0,
            ],
            'recent_checkins' => $attendances->take(50)->map(function ($att) {
                return [
                    'attendance_id' => $att->attendance_id,
                    'ticket_code' => $att->ticket?->ticket_code,
                    'participant_name' => $att->ticket?->registration?->user?->name ?? 'Peserta',
                    'participant_email' => $att->ticket?->registration?->user?->email ?? '-',
                    'checked_in_at' => $att->checked_in_at,
                ];
            })->values(),
        ]);
    }
}