<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user =$request->user();
        $roleId = (int)$user->role_id;

        $query = Ticket::with([
            'registration.event.category',
            'registration.event.presales',
            'registration.user',
            'registration.transaction',
            'attendance',
        ])->orderByDesc('ticket_id');

        if ($roleId === 3) {$query->whereHas('registration', function ($q) use ($user) {
                $q->where('user_id',$user->user_id);
            });
        } elseif ($roleId === 2) {$query->whereHas('registration.event', function ($q) use ($user) {
                $q->where('organizer_id',$user->user_id);
            });
        } elseif ($roleId === 4) {$assignedEventIds = $user->checkedEvents()->pluck('events.event_id');$query->whereHas('registration', function ($q) use ($assignedEventIds) {
                $q->whereIn('event_id',$assignedEventIds);
            });
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'registration_id' => 'required|exists:registrations,registration_id',
            'ticket_code' => 'required|string|max:100|unique:tickets,ticket_code',
            'qr_code' => 'nullable|string|max:100|unique:tickets,qr_code',
        ]);

        $registration = Registration::with('event')->findOrFail($request->registration_id);
        $user =$request->user();

        if ((int) $user->role_id !== 1 && (int) $registration->event?->organizer_id !== (int)$user->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat menerbitkan tiket untuk acara milik Anda.',
            ], 403);
        }

        $ticket = Ticket::create([
            'registration_id' => $request->registration_id,
            'ticket_code' => $request->ticket_code,
            'qr_code' => $request->qr_code ?? $request->ticket_code,
        ]);

        return response()->json($ticket->load(['registration.event', 'registration.user', 'attendance']), 201);
    }

    public function show(Request $request, string$id)
    {
        $ticket = Ticket::with([ 'registration.event.category', 'registration.event.organizer', 'registration.event.presales', 'registration.user', 'attendance', ])->findOrFail($id);

        $user =$request->user();
        $roleId = (int)$user->role_id;
        $isOwner = (int) $ticket->registration?->user_id === (int)$user->user_id;
        $isEventOrganizer =$roleId === 2 && (int) $ticket->registration?->event?->organizer_id === (int)$user->user_id;
        $isAssignedChecker = $roleId === 4 &&$user->checkedEvents()
            ->where('events.event_id', $ticket->registration?->event_id)
            ->exists();

        if ($roleId !== 1 && !$isOwner && !$isEventOrganizer && !$isAssignedChecker) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki izin melihat tiket ini.',
            ], 403);
        }

        return response()->json($ticket);
    }

    public function update(Request $request, string$id)
    {
        $ticket = Ticket::with('registration.event')->findOrFail($id);
        $user =$request->user();

        if ((int) $user->role_id !== 1 && (int) $ticket->registration?->event?->organizer_id !== (int)$user->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat mengubah tiket untuk acara milik Anda.',
            ], 403);
        }

        $request->validate([
            'registration_id' => 'required|exists:registrations,registration_id',
            'ticket_code' => 'required|string|max:100|unique:tickets,ticket_code,' . $id . ',ticket_id',
            'qr_code' => 'nullable|string|max:100|unique:tickets,qr_code,' . $id . ',ticket_id',
        ]);

        $targetRegistration = Registration::with('event')->findOrFail($request->registration_id);
        if ((int) $user->role_id !== 1 && (int) $targetRegistration->event?->organizer_id !== (int)$user->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Pendaftaran tujuan bukan milik acara Anda.',
            ], 403);
        }

        $ticket->update([
            'registration_id' => $request->registration_id,
            'ticket_code' => $request->ticket_code,
            'qr_code' => $request->qr_code ?? $request->ticket_code,
        ]);

        return response()->json($ticket->fresh(['registration.event', 'registration.user', 'attendance']));
    }

    public function destroy(Request $request, string$id)
    {
        $ticket = Ticket::with(['registration.event', 'attendance'])->find($id);
        if (!$ticket) {
            return response()->json(['message' => 'Ticket not found'], 404);
        }

        $user =$request->user();
        if ((int) $user->role_id !== 1 && (int) $ticket->registration?->event?->organizer_id !== (int)$user->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat menghapus tiket untuk acara milik Anda.',
            ], 403);
        }

        if ($ticket->attendance) {
            return response()->json([
                'message' => 'Tiket tidak dapat dihapus karena sudah digunakan untuk check-in.',
            ], 422);
        }

        $ticket->delete();

        return response()->json(['message' => 'Ticket deleted successfully']);
    }
}