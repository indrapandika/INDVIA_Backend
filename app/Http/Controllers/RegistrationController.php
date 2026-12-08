<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();$query = Registration::with([
            'event.category',
            'event.presales',
            'user',
            'ticket.attendance',
            'tickets.attendance',
            'transaction',
        ])->orderByDesc('registration_id');

        if ((int) $user->role_id === 3) {
            $query->where('user_id',$user->user_id);
        } elseif ((int) $user->role_id === 2) {$query->whereHas('event', function ($q) use ($user) {
                $q->where('organizer_id',$user->user_id);
            });
        } elseif ((int) $user->role_id === 4) {
            $assignedEventIds =$user->checkedEvents()->pluck('events.event_id');
            $query->whereIn('event_id',$assignedEventIds);
        }

        return response()->json($query->get());
    }

    public function show(Request $request, string$id)
    {
        $registration = Registration::with([ 'event.category', 'event.organizer', 'event.presales', 'user', 'ticket.attendance', 'tickets.attendance', 'transaction', ])->findOrFail($id);

        $user =$request->user();
        $roleId = (int)$user->role_id;
        $isOwner = (int) $registration->user_id === (int)$user->user_id;
        $isOrganizer =$roleId === 2 && (int) $registration->event?->organizer_id === (int)$user->user_id;
        $isAssignedChecker = $roleId === 4 &&$user->checkedEvents()
            ->where('events.event_id', $registration->event_id)
            ->exists();

        if ($roleId !== 1 && !$isOwner && !$isOrganizer && !$isAssignedChecker) {
            return response()->json([
                'message' => 'Akses ditolak. Anda tidak memiliki izin melihat detail pendaftaran ini.',
            ], 403);
        }

        return response()->json($registration);
    }

    public function store(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,event_id',
            'quantity' => 'nullable|integer|min:1|max:10',
        ]);

        $user =$request->user();
        $quantity = (int)$request->input('quantity', 1);

        try {
            $result = DB::transaction(function () use ($request, $user,$quantity) {
                // Kunci baris event untuk mencegah race condition kuota
                $event = Event::with(['presales', 'category'])
                    ->where('event_id', $request->event_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // 1. Kunci penjualan jika event belum published, sudah lewat, atau presale belum dimulai
                if (!$event->can_purchase) {
                    throw new \DomainException($event->sale_message);
                }

                // 2. Cek pendaftaran aktif ganda (cancelled, refunded, expired boleh daftar lagi)
                $existing = Registration::with(['transaction', 'tickets'])
                    ->where('event_id', $event->event_id)
                    ->where('user_id', $user->user_id)
                    ->whereIn('status', ['pending', 'pending_payment', 'approved', 'paid'])
                    ->first();

                if ($existing) {
                    throw new \DomainException('Anda sudah memiliki pendaftaran aktif pada acara ini.');
                }

                // 3. Cek sisa kuota total acara menggunakan SUM(quantity)
                $activeSold = (int) Registration::where('event_id',$event->event_id)
                    ->whereIn('status', ['pending', 'pending_payment', 'approved', 'paid'])
                    ->sum('quantity');

                $remainingQuota = max(0, (int) $event->quota -$activeSold);
                if ($quantity >$remainingQuota) {
                    throw new \DomainException(
                        $remainingQuota > 0
                            ? "Sisa kuota acara hanya tinggal {$remainingQuota} tiket."
                            : 'Maaf, kuota peserta untuk acara ini sudah penuh.'
                    );
                }

                $activePresale =$event->active_presale;
                $presaleName = $activePresale ? $activePresale->name : null;

                // 4. Cek sisa kuota khusus sesi presale (jika organizer mengatur kuota presale)
                if ($activePresale && !empty($activePresale->quota)) {
                    $presaleSold = (int) Registration::where('event_id',$event->event_id)
                        ->whereIn('status', ['pending', 'pending_payment', 'approved', 'paid'])
                        ->whereHas('transaction', fn ($q) => $q->where('presale_name',$activePresale->name))
                        ->sum('quantity');

                    $presaleRemaining = max(0, (int) $activePresale->quota -$presaleSold);
                    if ($quantity >$presaleRemaining) {
                        throw new \DomainException(
                            $presaleRemaining > 0
                                ? "Sisa kuota untuk {$activePresale->name} hanya tinggal {$presaleRemaining} tiket."
                                : "Kuota {$activePresale->name} sudah habis."
                        );
                    }
                }

                $unitPrice = (int)$event->effective_price;
                $totalAmount = $unitPrice * $quantity;
                $isFree =$totalAmount <= 0;

                $orderId = sprintf(
                    'EVH-%d-%d-%s',
                    $event->event_id,$user->user_id,
                    strtoupper(Str::random(6))
                );

                $registration = Registration::create([
                    'event_id' => $event->event_id,
                    'user_id' => $user->user_id,
                    'quantity' => $quantity,
                    'status' => $isFree ? 'paid' : 'pending_payment',
                ]);

                $transaction = Transaction::create([
                    'registration_id' => $registration->registration_id,
                    'order_id' => $orderId,
                    'presale_name' => $presaleName,
                    'amount' => $totalAmount,
                    'payment_status' => $isFree ? 'settlement' : 'pending',
                    'payment_type' => $isFree ? 'free' : null,
                    'paid_at' => $isFree ? now() : null,
                ]);

                $snapToken = null;
                if ($isFree) {
                    PaymentController::issueTickets($registration);
                } else {
                    $registration->setRelation('event', $event);$registration->setRelation('user', $user);$snapToken = PaymentController::requestSnapToken($transaction,$registration);
                    $transaction->update(['snap_token' =>$snapToken]);
                }

                return [
                    'is_free' => $isFree,
                    'snap_token' => $snapToken,
                    'order_id' => $orderId,
                    'registration' => $registration->fresh(['event', 'user', 'ticket', 'tickets.attendance', 'transaction']),
                ];
            });

            return response()->json([
                'message' => $result['is_free']
                    ? "Pendaftaran {$quantity} tiket gratis berhasil! Tiket QR Code langsung diterbitkan."
                    : "Pendaftaran {$quantity} tiket dibuat. Silakan selesaikan pembayaran melalui Midtrans.",
                ...$result, ], 201); } catch (\DomainException$e) {
            return response()->json([
                'message' => $e->getMessage(), ], 422); } catch (\Throwable$e) {
            return response()->json([
                'message' => 'Gagal memproses transaksi Midtrans: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, string$id)
    {
        $registration = Registration::with(['event', 'transaction', 'tickets.attendance'])
            ->findOrFail($id);
        $user =$request->user();

        if ((int) $user->role_id !== 3) {
            return response()->json([
                'message' => 'Persetujuan/penolakan manual dinonaktifkan karena status pendaftaran terotomasi oleh Payment Gateway Midtrans.',
            ], 403);
        }

        if ((int) $registration->user_id !== (int)$user->user_id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $currentStatus = strtolower($registration->status);

        if (in_array($currentStatus, ['cancelled', 'refunded', 'expired'], true)) {
            return response()->json([
                'message' => 'Pendaftaran ini sudah dibatalkan atau di-refund sebelumnya.',
            ], 422);
        }

        if (in_array($currentStatus, ['pending', 'pending_payment'], true)) {$registration->update(['status' => 'cancelled']);
            if ($registration->transaction) {$registration->transaction->update(['payment_status' => 'cancel']);
            }

            return response()->json([
                'message' => 'Pendaftaran berhasil dibatalkan dan kuota telah dikembalikan.',
                'registration' => $registration->fresh(['event', 'transaction', 'tickets']),
            ]);
        }

        if (in_array($currentStatus, ['paid', 'approved'], true)) {
            $hasCheckedInTicket =$registration->tickets->contains(fn ($t) =>$t->attendance !== null);
            if ($hasCheckedInTicket) {
                return response()->json([
                    'message' => 'Pembatalan/refund ditolak karena salah satu tiket sudah digunakan untuk check-in.',
                ], 422);
            }

            if ($registration->event?->event_datetime && now()->gte(Carbon::parse($registration->event->event_datetime))) {
                return response()->json([
                    'message' => 'Acara sudah dimulai atau berakhir sehingga pembatalan/refund tidak tersedia.',
                ], 422);
            }

            $tx =$registration->transaction;
            $paidAt = $tx?->paid_at ?? $registration->created_at;
            if ($paidAt && now()->gt(Carbon::parse($paidAt)->addHours(24))) {
                return response()->json([
                    'message' => 'Batas waktu pembatalan & refund (maksimal 24 jam setelah pembayaran) telah terlewati.',
                ], 422);
            }

            $isPaidMoney = $tx && (int)$tx->amount > 0;

            if ($isPaidMoney &&$tx->order_id) {
                try {
                    $serverKey = config('services.midtrans.server_key');$isProduction = (bool) config('services.midtrans.is_production');

                    $refundRes = Http::withOptions(['verify' =>$isProduction])
                        ->withBasicAuth($serverKey, '')
                        ->acceptJson()
                        ->post(PaymentController::getCoreApiUrl() . '/' . urlencode($tx->order_id) . '/refund', [
                            'refund_key' => 'REF-' . $tx->order_id . '-' . time(),
                            'amount' => (int) $tx->amount,
                            'reason' => 'Pembatalan peserta dalam 24 jam',
                        ]);

                    if (!$refundRes->successful()) {
                        $errReason =$refundRes->json('status_message')
                            ?? 'Metode pembayaran ini tidak mendukung refund otomatis atau sedang diproses bank.';

                        return response()->json([
                            'message' => 'Refund ditolak oleh Midtrans: ' . $errReason, ], 422); } } catch (\Throwable$e) {
                    return response()->json([
                        'message' => 'Gagal menghubungi server Midtrans untuk memproses refund. Silakan coba beberapa saat lagi.',
                    ], 502);
                }
            }

            DB::transaction(function () use ($registration,$tx, $isPaidMoney) {$registration->tickets()->delete();

                $registration->update([
                    'status' => $isPaidMoney ? 'refunded' : 'cancelled',
                ]);

                if ($tx) {$tx->update([
                        'payment_status' => $isPaidMoney ? 'refund' : 'cancel',
                    ]);
                }
            });

            return response()->json([
                'message' => $isPaidMoney
                    ? 'Seluruh tiket pada pesanan ini dibatalkan, QR dinonaktifkan, dan dana dikembalikan melalui Midtrans.'
                    : 'Pendaftaran acara gratis berhasil dibatalkan dan seluruh tiket QR dinonaktifkan.',
                'registration' => $registration->fresh(['event', 'transaction', 'tickets']),
            ]);
        }

        return response()->json(['message' => 'Status pendaftaran tidak valid untuk dibatalkan.'], 422);
    }

    public function destroy(Request $request, string$id)
    {
        $registration = Registration::with(['event', 'tickets.attendance', 'transaction'])
            ->findOrFail($id);
        $user =$request->user();

        if ((int) $user->role_id !== 1 && (int) $registration->event?->organizer_id !== (int)$user->user_id) {
            return response()->json([
                'message' => 'Akses ditolak. Anda hanya dapat menghapus pendaftaran pada acara milik Anda.',
            ], 403);
        }

        $hasCheckedIn =$registration->tickets->contains(fn ($t) =>$t->attendance !== null);
        if ($hasCheckedIn) {
            return response()->json([
                'message' => 'Pendaftaran tidak dapat dihapus karena tiket sudah digunakan untuk check-in.',
            ], 422);
        }

        DB::transaction(function () use ($registration) {$registration->tickets()->delete();
            $registration->transaction()->delete();$registration->delete();
        });

        return response()->json(['message' => 'Data pendaftaran berhasil dihapus.']);
    }
}