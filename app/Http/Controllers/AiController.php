<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    /**
     * Chatbot Asisten Acara (Mini-RAG berbasis data real-time database)
     */
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:500',
            'history' => 'nullable|array|max:6',
            'history.*.role' => 'required_with:history|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:1000',
        ]);

        // Ambil data acara aktif langsung dari database sebagai konteks AI
        $events = Event::with(['category', 'presales', 'organizer'])
            ->withSum([
                'registrations' => fn ($q) => $q->whereIn('status', ['pending', 'pending_payment', 'approved', 'paid']),
            ], 'quantity')
            ->whereIn('status', ['published', 'ongoing'])
            ->orderBy('event_datetime')
            ->get();

        $catalogContext = $events->isEmpty()
            ? 'Saat ini belum ada acara yang dipublikasikan di EventHub.'
            : $events->map(function ($ev) {
                $sold = (int) ($ev->tickets_sold ?? 0);
                $remaining = max(0, (int) $ev->quota - $sold);
                $price = (int) $ev->effective_price;
                $priceLabel = $price > 0 ? 'Rp ' . number_format($price, 0, ',', '.') : 'Gratis';
                $presaleInfo = $ev->active_presale
                    ? "Sedang {$ev->active_presale->name}"
                    : $ev->sale_message;

                return implode(' | ', [
                    "Judul: {$ev->title}",
                    'Kategori: ' . ($ev->category?->category_name ?? 'Umum'),
                    "Jadwal: {$ev->event_datetime}",
                    "Harga Saat Ini: {$priceLabel} ({$presaleInfo})",
                    "Sisa Kuota: {$remaining}/{$ev->quota} kursi",
                    'Penyelenggara: ' . ($ev->organizer?->name ?? '-'),
                    "Link: /events/{$ev->slug}",
                    'Deskripsi: ' . mb_substr(strip_tags((string) $ev->description), 0, 180),
                ]);
            })->implode("\n");

        $systemPrompt = <<<PROMPT
Kamu adalah EventHub Assistant, asisten virtual resmi platform manajemen acara EventHub.
Jawablah dalam Bahasa Indonesia yang ramah, ringkas, dan akurat (maksimal 1-2 paragraf atau poin singkat).

Aturan platform EventHub:
- Pembayaran menggunakan Midtrans (Virtual Account, QRIS, E-Wallet, Kartu) atau Gratis.
- Setelah lunas, tiket QR Code diterbitkan otomatis (bisa beli hingga 10 tiket sekaligus, masing-masing dapat QR unik).
- Pembatalan & refund tersedia maksimal 24 jam setelah pembayaran selama acara belum mulai dan tiket belum check-in.
- Jawab HANYA berdasarkan data katalog acara di bawah ini. Jangan mengarang acara yang tidak ada.

DATA KATALOG ACARA REAL-TIME:
{$catalogContext}
PROMPT;

        $historyText = '';
        if (!empty($validated['history'])) {
            $historyText = collect($validated['history'])
                ->map(fn ($m) => ($m['role'] === 'user' ? 'User' : 'Assistant') . ': ' . $m['content'])
                ->implode("\n") . "\n";
        }

        $userPrompt = $historyText . 'User: ' . trim($validated['message']);

        try {
            $reply = $this->callLlm($systemPrompt, $userPrompt);

            return response()->json([
                'reply' => $reply,
                'provider' => config('services.ai.provider'),
                'events_indexed' => $events->count(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Layanan AI sedang tidak tersedia: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Generator Deskripsi Acara otomatis untuk Organizer / Admin
     */
    public function generateDescription(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'category' => 'nullable|string|max:80',
            'event_datetime' => 'nullable|string|max:60',
            'price' => 'nullable|numeric|min:0',
            'keywords' => 'nullable|string|max:200',
        ]);

        $priceText = isset($validated['price']) && (int) $validated['price'] > 0
            ? 'Rp ' . number_format((int) $validated['price'], 0, ',', '.')
            : 'Gratis';

        $systemPrompt = 'Kamu adalah copywriter profesional untuk acara kampus, konser, seminar, dan kompetisi. Tulis deskripsi acara dalam Bahasa Indonesia yang menarik, jelas, tanpa format markdown bintang (**) berlebihan, maksimal 3 paragraf singkat berisi gambaran acara, manfaat/highlight peserta, dan ajakan mendaftar.';

        $userPrompt = "Buatkan deskripsi acara berdasarkan detail berikut:\n"
            . "- Judul Acara: {$validated['title']}\n"
            . '- Kategori: ' . ($validated['category'] ?? 'Umum') . "\n"
            . '- Jadwal: ' . ($validated['event_datetime'] ?? 'Segera diumumkan') . "\n"
            . "- Harga Tiket: {$priceText}\n"
            . (!empty($validated['keywords']) ? "- Catatan/Highlight: {$validated['keywords']}\n" : '');

        try {
            $description = $this->callLlm($systemPrompt, $userPrompt);

            return response()->json([
                'description' => trim($description),
                'provider' => config('services.ai.provider'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal membuat deskripsi dengan AI: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Pemanggil LLM terpusat (mendukung Google Gemini & Groq)
     */
    private function callLlm(string $systemPrompt, string $userPrompt): string
    {
        $provider = strtolower((string) config('services.ai.provider', 'gemini'));
        $verifySsl = config('app.env') === 'production';

        if ($provider === 'groq') {
            $apiKey = config('services.ai.groq_key');
            if (empty($apiKey)) {
                throw new \RuntimeException('GROQ_API_KEY belum diatur di file .env backend.');
            }

            $response = Http::withOptions(['verify' => $verifySsl])
                ->timeout(25)
                ->withToken($apiKey)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => config('services.ai.groq_model', 'llama-3.3-70b-versatile'),
                    'temperature' => 0.6,
                    'max_tokens' => 500,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            if (!$response->successful()) {
                throw new \RuntimeException($response->json('error.message') ?? 'Groq API error (' . $response->status() . ')');
            }

            return trim((string) $response->json('choices.0.message.content', ''));
        }

        // Default: Google Gemini API
        $apiKey = config('services.ai.gemini_key');
        if (empty($apiKey)) {
            throw new \RuntimeException('GEMINI_API_KEY belum diatur di file .env backend.');
        }

        $model = config('services.ai.gemini_model', 'gemini-2.5-flash');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

        $response = Http::withOptions(['verify' => $verifySsl])
            ->timeout(25)
            ->post($url, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userPrompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.6,
                    'maxOutputTokens' => 600,
                ],
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException($response->json('error.message') ?? 'Gemini API error (' . $response->status() . ')');
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (empty($text)) {
            throw new \RuntimeException('Respons kosong dari layanan AI.');
        }

        return trim($text);
    }
}