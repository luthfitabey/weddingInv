<?php

namespace Database\\Seeders;

use App\\Models\\Invitation;
use Illuminate\\Database\\Seeder;

class InvitationGuestDemoSeeder extends Seeder
{
    /**
     * Add repeatable guest, RSVP, and wishes demo records.
     * This seeder is intentionally restricted to local/testing databases.
     */
    public function run(): void
    {
        if (! app()->environment('local') && ! app()->environment('testing')) {
            $this->command?->warn('Invitation guest demo data is limited to local and testing environments.');

            return;
        }

        $invitation = Invitation::query()
            ->where('slug', 'demo-aditya-kirana')
            ->first();

        $invitation->forceFill(['rsvp_maybe_enabled' => true])->save();

        if (! $invitation) {
            $this->command?->warn('Demo invitation not found; guest demo data was skipped.');

            return;
        }

        $guests = [
            [
                'name' => 'Keluarga Bapak Arman',
                'whatsapp' => '+6281200001001',
                'email' => 'arman@example.test',
                'category' => 'family',
                'group_name' => 'Keluarga Pria',
                'rsvp_status' => 'attending',
                'attendee_count' => 3,
                'rsvp_name' => 'Arman sekeluarga',
                'rsvp_message' => 'Insyaallah hadir bersama keluarga.',
                'wish' => 'Selamat menempuh hidup baru. Semoga menjadi keluarga yang sakinah.',
                'wish_status' => 'approved',
            ],
            [
                'name' => 'Ibu Ratna',
                'whatsapp' => '+6281200001002',
                'email' => 'ratna@example.test',
                'category' => 'family',
                'group_name' => 'Keluarga Pria',
                'rsvp_status' => 'attending',
                'attendee_count' => 2,
                'rsvp_name' => 'Ratna dan suami',
                'rsvp_message' => 'Dengan senang hati kami hadir.',
                'wish' => 'Semoga cinta dan kebahagiaan selalu menyertai perjalanan kalian.',
                'wish_status' => 'approved',
            ],
            [
                'name' => 'Bima Saputra',
                'whatsapp' => '+6281200001003',
                'email' => 'bima@example.test',
                'category' => 'friend',
                'group_name' => 'Sahabat',
                'rsvp_status' => 'attending',
                'attendee_count' => 1,
                'rsvp_name' => 'Bima',
                'rsvp_message' => 'Siap datang!',
                'wish' => 'Congrats Aditya dan Kirana! Bahagia selalu.',
                'wish_status' => 'approved',
            ],
            [
                'name' => 'Nadia Putri',
                'whatsapp' => '+6281200001004',
                'email' => 'nadia@example.test',
                'category' => 'friend',
                'group_name' => 'Sahabat',
                'rsvp_status' => 'not_attending',
                'attendee_count' => 0,
                'rsvp_name' => 'Nadia',
                'rsvp_message' => 'Mohon maaf belum bisa hadir. Doa terbaik untuk kalian.',
                'wish' => null,
                'wish_status' => null,
            ],
            [
                'name' => 'Rizky Ramadhan',
                'whatsapp' => '+6281200001005',
                'email' => 'rizky@example.test',
                'category' => 'colleague',
                'group_name' => 'Rekan Kerja',
                'rsvp_status' => 'maybe',
                'attendee_count' => 0,
                'rsvp_name' => 'Rizky',
                'rsvp_message' => 'Saya konfirmasi kembali nanti.',
                'wish' => null,
                'wish_status' => null,
            ],
            [
                'name' => 'Dewi Anggraini',
                'whatsapp' => '+6281200001006',
                'email' => 'dewi@example.test',
                'category' => 'colleague',
                'group_name' => 'Rekan Kerja',
                'rsvp_status' => 'pending',
                'attendee_count' => 0,
                'rsvp_name' => null,
                'rsvp_message' => null,
                'wish' => null,
                'wish_status' => null,
            ],
            [
                'name' => 'Keluarga Ibu Lestari',
                'whatsapp' => '+6281200001007',
                'email' => 'lestari@example.test',
                'category' => 'family',
                'group_name' => 'Keluarga Wanita',
                'rsvp_status' => 'attending',
                'attendee_count' => 4,
                'rsvp_name' => 'Lestari sekeluarga',
                'rsvp_message' => 'Kami sekeluarga akan hadir.',
                'wish' => 'Semoga menjadi pasangan yang saling menguatkan hingga akhir hayat.',
                'wish_status' => 'pending',
            ],
            [
                'name' => 'Fajar Nugraha',
                'whatsapp' => '+6281200001008',
                'email' => 'fajar@example.test',
                'category' => 'friend',
                'group_name' => 'Sahabat',
                'rsvp_status' => 'pending',
                'attendee_count' => 0,
                'rsvp_name' => null,
                'rsvp_message' => null,
                'wish' => null,
                'wish_status' => null,
            ],
        ];

        foreach ($guests as $index => $data) {
            $guest = $invitation->guests()->updateOrCreate(
                ['whatsapp' => $data['whatsapp']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'category' => $data['category'],
                    'group_name' => $data['group_name'],
                    'address' => null,
                    'notes' => 'Data demo untuk pengujian manajemen tamu.',
                ]
            );

            $guest->forceFill([
                'delivery_status' => $index < 5 ? 'sent' : 'pending',
                'delivered_at' => $index < 5 ? now()->subDays(2) : null,
                'rsvp_status' => $data['rsvp_status'],
                'attendee_count' => $data['attendee_count'],
                'rsvp_name' => $data['rsvp_name'],
                'rsvp_message' => $data['rsvp_message'],
                'rsvp_submitted_at' => $data['rsvp_status'] === 'pending' ? null : now()->subDays(1),
                'visit_count' => $index < 6 ? ($index % 3) + 1 : 0,
                'last_visited_at' => $index < 6 ? now()->subHours($index + 1) : null,
                'checked_in_at' => $index === 0 ? now()->subMinutes(30) : null,
            ])->save();

            if ($data['wish']) {
                $guest->wishes()->updateOrCreate(
                    ['sender_name' => $data['name']],
                    [
                        'invitation_id' => $invitation->id,
                        'message' => $data['wish'],
                        'status' => $data['wish_status'],
                    ]
                );
            }
        }
    }
}
