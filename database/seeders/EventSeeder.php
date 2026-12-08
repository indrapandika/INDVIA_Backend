<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $category = function (string $name): int {
            $id = DB::table('categories')
                ->where('category_name', $name)
                ->value('category_id');

            if (!$id) {
                throw new RuntimeException("Kategori {$name} tidak ditemukan.");
            }

            return $id;
        };

        $posterSetA = json_encode([
            'posters/5xPc36qmLauPjYBD0Jm0vA9QMLSO3bdnCv6jBFlj.jpg',
            'posters/JWasaYZlqDVcTzPI6ZDj8mANQqKORx5ufJ7b9kEV.jpg',
        ]);

        $posterSetB = json_encode([
            'posters/lzc0FKiuUy9qQOMZZ7HmHgVWWsutdhHlZmcuhKJz.jpg',
            'posters/A5hNmhkZ3vluTO9ZnkSGelyZDXsQHZhzs8FkdOZI.jpg',
            'posters/BJDQiDTQBKEldhmVguAQkNytLywXJG2rgfACoDqs.jpg',
            'posters/hHDHPZARJGQDyxphpdmrlQDGAww0RP8wXxkhi0zX.jpg',
        ]);

        // =========================================================================
        // 1. 9 ACARA AKTIF (Grid 3x3 di Katalog — Mencakup 7 Kategori & Semua Skenario)
        // =========================================================================
        $events = [
            [
                'organizer_email' => 'hmjti@ems.com',
                'title' => 'IT Mission #12',
                'slug' => 'it-mission-12-2026',
                'category' => 'Seminar',
                'description' => 'Seminar dan workshop HMJ Teknik Informatika Undiksha yang membahas perkembangan teknologi informasi, kreativitas digital, dan praktik langsung pengembangan sistem cerdas.',
                'price' => 0,
                'images' => $posterSetA,
                'event_datetime' => '2026-12-10 19:00:00',
                'quota' => 150,
                'status' => 'published',
                'checker_emails' => ['checker4@ems.com', 'checker5@ems.com'],
            ],
            [
                'organizer_email' => 'hmjti@ems.com',
                'title' => 'Infinity Music Festival 2026',
                'slug' => 'infinity-music-festival-2026',
                'category' => 'Musik',
                'description' => 'Festival musik mahasiswa yang menghadirkan penampilan band kampus, musisi lokal Bali, dan panggung hiburan akhir tahun.',
                'price' => 100000,
                'images' => $posterSetB,
                'event_datetime' => '2026-12-20 16:00:00',
                'quota' => 500,
                'status' => 'published',
                'checker_emails' => ['checker4@ems.com', 'checker6@ems.com'],
            ],
            [
                'organizer_email' => 'hmjti@ems.com',
                'title' => 'Campus Acoustic Night 2026',
                'slug' => 'campus-acoustic-night-2026',
                'category' => 'Musik',
                'description' => 'Pertunjukan musik akustik santai yang menampilkan bakat seni dan musisi indie dari komunitas mahasiswa Undiksha.',
                'price' => 75000,
                'images' => $posterSetA,
                'event_datetime' => '2026-12-27 18:00:00',
                'quota' => 200,
                'status' => 'published',
                'checker_emails' => ['checker5@ems.com', 'checker6@ems.com'],
            ],
            [
                'organizer_email' => 'hmjba@ems.com',
                'title' => 'Sound of Campus 2027',
                'slug' => 'sound-of-campus-2027',
                'category' => 'Musik',
                'description' => 'Festival musik pembuka tahun baru kampus yang menggabungkan konser band mahasiswa, kolaborasi lintas fakultas, dan pertunjukan budaya.',
                'price' => 150000,
                'images' => $posterSetB,
                'event_datetime' => '2027-01-25 16:00:00',
                'quota' => 700,
                'status' => 'published',
            ],
            [
                'organizer_email' => 'bemftk@ems.com',
                'title' => 'Eco-Tech Campus Action 2026',
                'slug' => 'eco-tech-campus-action-2026',
                'category' => 'Sosial',
                'description' => 'Aksi sosial dan lingkungan kampus yang mengajak mahasiswa berpartisipasi dalam pengelolaan sampah serta pemanfaatan teknologi ramah lingkungan.',
                'price' => 0,
                'images' => $posterSetA,
                'event_datetime' => '2026-12-14 07:00:00',
                'quota' => 150,
                'status' => 'published',
            ],
            [
                'organizer_email' => 'bemfe@ems.com',
                'title' => 'Economic Creative Expo 2026',
                'slug' => 'economic-creative-expo-2026',
                'category' => 'Kuliner',
                'description' => 'Pameran kuliner dan kewirausahaan mahasiswa yang menghadirkan tenant makanan, minuman kekinian, dan produk UMKM lokal.',
                'price' => 15000,
                'images' => $posterSetB,
                'event_datetime' => '2026-12-18 09:00:00',
                'quota' => 300,
                'status' => 'published',
                'checker_emails' => ['checker1@ems.com', 'checker2@ems.com'],
            ],
            [
                'organizer_email' => 'ukmkomputer@ems.com',
                'title' => 'Coding Bootcamp 2026',
                'slug' => 'coding-bootcamp-2026',
                'category' => 'Pendidikan',
                'description' => 'Pelatihan intensif pengembangan aplikasi web modern menggunakan Laravel dan React dari dasar hingga deployment.',
                'price' => 50000,
                'images' => $posterSetA,
                'event_datetime' => '2026-12-19 09:00:00',
                'quota' => 100,
                'status' => 'published',
                'checker_emails' => ['checker7@ems.com', 'checker8@ems.com'],
            ],
            [
                'organizer_email' => 'bemftk@ems.com',
                'title' => 'FTK Sport Competition 2026',
                'slug' => 'ftk-sport-competition-2026',
                'category' => 'Olahraga',
                'description' => 'Kompetisi olahraga antarmahasiswa Fakultas Teknik dan Kejuruan untuk menumbuhkan sportivitas dan solidaritas kampus.',
                'price' => 20000,
                'images' => $posterSetB,
                'event_datetime' => '2026-12-22 08:00:00',
                'quota' => 250,
                'status' => 'published',
                'checker_emails' => ['checker1@ems.com', 'checker3@ems.com'],
            ],
            [
                'organizer_email' => 'hmjti@ems.com',
                'title' => 'IT Camp 2027',
                'slug' => 'it-camp-2027',
                'category' => 'Organisasi',
                'description' => 'Kegiatan kemah dan kepemimpinan mahasiswa Jurusan Teknik Informatika untuk mempererat kebersamaan serta kolaborasi antarangakatan.',
                'price' => 50000,
                'images' => $posterSetA,
                'event_datetime' => '2027-01-16 08:00:00',
                'quota' => 100,
                'status' => 'published',
            ],
        ];

        foreach ($events as $event) {
            $organizerId = DB::table('users')
                ->where('email', $event['organizer_email'])
                ->value('user_id');

            if (!$organizerId) {
                throw new RuntimeException("Organizer {$event['organizer_email']} tidak ditemukan.");
            }

            DB::table('events')->updateOrInsert(
                ['slug' => $event['slug']],
                [
                    'organizer_id' => $organizerId,
                    'category_id' => $category($event['category']),
                    'title' => $event['title'],
                    'slug' => $event['slug'],
                    'description' => $event['description'],
                    'price' => $event['price'],
                    'images' => $event['images'],
                    'event_datetime' => $event['event_datetime'],
                    'quota' => $event['quota'],
                    'status' => $event['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            if (!empty($event['checker_emails'])) {
                $eventId = DB::table('events')
                    ->where('slug', $event['slug'])
                    ->value('event_id');

                foreach ($event['checker_emails'] as $checkerEmail) {
                    $checkerId = DB::table('users')
                        ->where('email', $checkerEmail)
                        ->where('role_id', 4)
                        ->value('user_id');

                    if ($checkerId && $eventId) {
                        DB::table('event_checkers')->updateOrInsert(
                            [
                                'event_id' => $eventId,
                                'user_id' => $checkerId,
                            ],
                            [
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            }
        }

        // =========================================================================
        // 2. PRESALE KHUSUS KATEGORI MUSIK (Siap Gladi Resik 8 Des & Demo 10 Des 2026)
        // =========================================================================
        $presaleData = [
            // Skenario A: Presale 1 SEDANG AKTIF (1–14 Des 2026)
            'infinity-music-festival-2026' => [
                [
                    'name' => 'Presale 1',
                    'price' => 50000,
                    'starts_at' => '2026-12-01 00:00:00',
                    'ends_at' => '2026-12-14 23:59:59',
                    'quota' => 100,
                ],
                [
                    'name' => 'Presale 2',
                    'price' => 75000,
                    'starts_at' => '2026-12-15 00:00:00',
                    'ends_at' => '2026-12-19 23:59:59',
                    'quota' => 150,
                ],
            ],
            // Skenario B: Presale 1 BERAKHIR (7 Des), Presale 2 OTOMATIS AKTIF (8–20 Des 2026)
            'campus-acoustic-night-2026' => [
                [
                    'name' => 'Presale 1',
                    'price' => 35000,
                    'starts_at' => '2026-12-01 00:00:00',
                    'ends_at' => '2026-12-07 23:59:59',
                    'quota' => 50,
                ],
                [
                    'name' => 'Presale 2',
                    'price' => 50000,
                    'starts_at' => '2026-12-08 00:00:00',
                    'ends_at' => '2026-12-20 23:59:59',
                    'quota' => 75,
                ],
            ],
            // Skenario C: Penjualan BELUM DIBUKA (upcoming, mulai 15 Des 2026)
            'sound-of-campus-2027' => [
                [
                    'name' => 'Presale 1',
                    'price' => 75000,
                    'starts_at' => '2026-12-15 00:00:00',
                    'ends_at' => '2026-12-31 23:59:59',
                    'quota' => 150,
                ],
                [
                    'name' => 'Presale 2',
                    'price' => 100000,
                    'starts_at' => '2027-01-01 00:00:00',
                    'ends_at' => '2027-01-20 23:59:59',
                    'quota' => 200,
                ],
            ],
        ];

        foreach ($presaleData as $slug => $presales) {
            $eventId = DB::table('events')->where('slug', $slug)->value('event_id');
            if (!$eventId) {
                continue;
            }

            foreach ($presales as $presale) {
                DB::table('event_presales')->updateOrInsert(
                    [
                        'event_id' => $eventId,
                        'name' => $presale['name'],
                    ],
                    [
                        'price' => $presale['price'],
                        'starts_at' => $presale['starts_at'],
                        'ends_at' => $presale['ends_at'],
                        'quota' => $presale['quota'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // =========================================================================
        // 3. DATA DEMO LIVE: CHECK-IN QR, MULTI-TIKET, & REFUND 24 JAM
        // =========================================================================

        // 3A. IT Mission #12: 5 peserta (2 sudah check-in, 3 siap discan saat demo)
        $itMissionId = DB::table('events')->where('slug', 'it-mission-12-2026')->value('event_id');
        if ($itMissionId) {
            $demoParticipants = [
                ['email' => 'karmila@ems.com', 'code' => 'ITM12-DEMO-01', 'checked_in' => true],
                ['email' => 'arya@ems.com',    'code' => 'ITM12-DEMO-02', 'checked_in' => true],
                ['email' => 'putri@ems.com',   'code' => 'ITM12-DEMO-03', 'checked_in' => false],
                ['email' => 'komang@ems.com',  'code' => 'ITM12-DEMO-04', 'checked_in' => false],
                ['email' => 'dewa@ems.com',    'code' => 'ITM12-DEMO-05', 'checked_in' => false],
            ];

            foreach ($demoParticipants as $item) {
                $userId = DB::table('users')->where('email', $item['email'])->value('user_id');
                if (!$userId) {
                    continue;
                }

                $regId = DB::table('registrations')
                    ->where('event_id', $itMissionId)
                    ->where('user_id', $userId)
                    ->value('registration_id');

                if (!$regId) {
                    $regId = DB::table('registrations')->insertGetId(
                        [
                            'event_id' => $itMissionId,
                            'user_id' => $userId,
                            'quantity' => 1,
                            'status' => 'paid',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        'registration_id'
                    );
                }

                DB::table('transactions')->updateOrInsert(
                    ['registration_id' => $regId],
                    [
                        'order_id' => 'DEMO-ITM12-' . $userId,
                        'presale_name' => null,
                        'amount' => 0,
                        'payment_status' => 'settlement',
                        'payment_type' => 'free',
                        'snap_token' => null,
                        'paid_at' => now()->subHours(3)->format('Y-m-d H:i:s'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                DB::table('tickets')->updateOrInsert(
                    ['ticket_code' => $item['code']],
                    [
                        'registration_id' => $regId,
                        'qr_code' => $item['code'],
                    ]
                );

                $ticketId = DB::table('tickets')
                    ->where('ticket_code', $item['code'])
                    ->value('ticket_id');

                if ($item['checked_in']) {
                    DB::table('attendances')->updateOrInsert(
                        ['ticket_id' => $ticketId],
                        ['checked_in_at' => now()->subHour()->format('Y-m-d H:i:s')]
                    );
                } else {
                    DB::table('attendances')->where('ticket_id', $ticketId)->delete();
                }
            }
        }

        // 3B. Infinity Music Festival 2026: Multi-Tiket (2 tiket Presale 1, paid_at 2 jam lalu agar tombol Refund 24j aktif)
        $imfId = DB::table('events')->where('slug', 'infinity-music-festival-2026')->value('event_id');
        $karmilaId = DB::table('users')->where('email', 'karmila@ems.com')->value('user_id');
        if ($imfId && $karmilaId) {
            $imfRegId = DB::table('registrations')
                ->where('event_id', $imfId)
                ->where('user_id', $karmilaId)
                ->value('registration_id');

            if (!$imfRegId) {
                $imfRegId = DB::table('registrations')->insertGetId(
                    [
                        'event_id' => $imfId,
                        'user_id' => $karmilaId,
                        'quantity' => 2,
                        'status' => 'paid',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    'registration_id'
                );
            }

            DB::table('transactions')->updateOrInsert(
                ['registration_id' => $imfRegId],
                [
                    'order_id' => 'DEMO-IMF26-' . $karmilaId,
                    'presale_name' => 'Presale 1',
                    'amount' => 100000, // 2 x Rp 50.000
                    'payment_status' => 'settlement',
                    'payment_type' => 'qris',
                    'snap_token' => null,
                    'paid_at' => now()->subHours(2)->format('Y-m-d H:i:s'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            foreach (['IMF26-DEMO-01', 'IMF26-DEMO-02'] as $code) {
                DB::table('tickets')->updateOrInsert(
                    ['ticket_code' => $code],
                    [
                        'registration_id' => $imfRegId,
                        'qr_code' => $code,
                    ]
                );
            }
        }

        // =========================================================================
        // 4. 2 ACARA HISTORIS (Cukup untuk Statistik Laporan Kehadiran 75%)
        // =========================================================================
        $historicalEvents = [
            [
                'organizer_email' => 'hmjti@ems.com',
                'title' => 'National Digital Seminar 2026',
                'slug' => 'national-digital-seminar-2026',
                'category' => 'Seminar',
                'description' => 'Seminar nasional yang membahas kecerdasan buatan, transformasi digital, dan teknologi masa depan.',
                'price' => 30000,
                'images' => $posterSetB,
                'event_datetime' => '2026-11-15 09:00:00',
                'quota' => 250,
                'checker_emails' => ['checker4@ems.com', 'checker5@ems.com'],
            ],
            [
                'organizer_email' => 'bemfe@ems.com',
                'title' => 'Campus Music Festival 2026',
                'slug' => 'campus-music-festival-2026',
                'category' => 'Musik',
                'description' => 'Festival musik kampus yang menghadirkan band mahasiswa dan musisi lokal.',
                'price' => 50000,
                'images' => $posterSetA,
                'event_datetime' => '2026-11-22 16:00:00',
                'quota' => 300,
                'checker_emails' => ['checker1@ems.com', 'checker2@ems.com'],
            ],
        ];

        $participants = DB::table('users')
            ->where('role_id', 3)
            ->orderBy('user_id')
            ->get();

        foreach ($historicalEvents as $event) {
            $organizerId = DB::table('users')
                ->where('email', $event['organizer_email'])
                ->value('user_id');

            if (!$organizerId) {
                throw new RuntimeException("Organizer {$event['organizer_email']} tidak ditemukan.");
            }

            DB::table('events')->updateOrInsert(
                ['slug' => $event['slug']],
                [
                    'organizer_id' => $organizerId,
                    'category_id' => $category($event['category']),
                    'title' => $event['title'],
                    'slug' => $event['slug'],
                    'description' => $event['description'],
                    'price' => $event['price'],
                    'images' => $event['images'],
                    'event_datetime' => $event['event_datetime'],
                    'quota' => $event['quota'],
                    'status' => 'completed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $eventId = DB::table('events')->where('slug', $event['slug'])->value('event_id');

            foreach ($event['checker_emails'] as $checkerEmail) {
                $checkerId = DB::table('users')
                    ->where('email', $checkerEmail)
                    ->where('role_id', 4)
                    ->value('user_id');

                if ($checkerId && $eventId) {
                    DB::table('event_checkers')->updateOrInsert(
                        [
                            'event_id' => $eventId,
                            'user_id' => $checkerId,
                        ],
                        [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            foreach ($participants->take(8) as $index => $participant) {
                $registrationId = DB::table('registrations')
                    ->where('event_id', $eventId)
                    ->where('user_id', $participant->user_id)
                    ->value('registration_id');

                if (!$registrationId) {
                    $registrationId = DB::table('registrations')->insertGetId(
                        [
                            'event_id' => $eventId,
                            'user_id' => $participant->user_id,
                            'quantity' => 1,
                            'status' => 'paid',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                        'registration_id'
                    );
                }

                DB::table('transactions')->updateOrInsert(
                    ['registration_id' => $registrationId],
                    [
                        'order_id' => 'HIST-' . $event['slug'] . '-' . $participant->user_id,
                        'presale_name' => null,
                        'amount' => $event['price'],
                        'payment_status' => 'settlement',
                        'payment_type' => 'bank_transfer',
                        'snap_token' => null,
                        'paid_at' => date(
                            'Y-m-d H:i:s',
                            strtotime($event['event_datetime'] . ' -2 days')
                        ),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                $ticketCode = 'EVT-' . $event['slug'] . '-' . $participant->user_id;

                DB::table('tickets')->updateOrInsert(
                    ['ticket_code' => $ticketCode],
                    [
                        'registration_id' => $registrationId,
                        'qr_code' => 'QR-' . $event['slug'] . '-' . $participant->user_id,
                    ]
                );

                $ticketId = DB::table('tickets')
                    ->where('ticket_code', $ticketCode)
                    ->value('ticket_id');

                // Hanya 6 dari 8 peserta hadir (75%)
                if ($index < 6) {
                    DB::table('attendances')->updateOrInsert(
                        ['ticket_id' => $ticketId],
                        ['checked_in_at' => $event['event_datetime']]
                    );
                } else {
                    DB::table('attendances')->where('ticket_id', $ticketId)->delete();
                }
            }
        }
    }
}