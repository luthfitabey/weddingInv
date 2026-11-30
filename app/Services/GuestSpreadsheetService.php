<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationGuest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestSpreadsheetService
{
    private const TEMPLATE_HEADERS = ['nama', 'whatsapp', 'email', 'kategori', 'grup', 'alamat', 'catatan'];

    /**
     * @return array{valid: array<int, array<string, mixed>>, failed: array<int, array{row: int, errors: array<int, string>}>}
     */
    public function previewImport(Invitation $invitation, UploadedFile $file): array
    {
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (SpreadsheetException) {
            throw ValidationException::withMessages(['file' => 'File Excel tidak dapat dibaca.']);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();

        if ($highestRow > 501) {
            throw ValidationException::withMessages(['file' => 'Impor dibatasi maksimal 500 baris data.']);
        }

        $headers = [];
        for ($column = 1; $column <= count(self::TEMPLATE_HEADERS); $column++) {
            $headers[] = mb_strtolower(trim((string) $sheet->getCell([$column, 1])->getValue()));
        }

        if ($headers !== self::TEMPLATE_HEADERS) {
            throw ValidationException::withMessages([
                'file' => 'Kolom tidak sesuai. Unduh template Excel dan gunakan header yang disediakan.',
            ]);
        }

        $existing = $this->duplicateKeys($invitation);
        $valid = [];
        $failed = [];

        for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
            $row = [];
            foreach (self::TEMPLATE_HEADERS as $index => $field) {
                $row[$field] = trim((string) $sheet->getCell([$index + 1, $rowNumber])->getValue());
            }

            if (count(array_filter($row, fn ($value) => $value !== '')) === 0) {
                continue;
            }

            $attributes = [
                'name' => $row['nama'],
                'whatsapp' => $row['whatsapp'],
                'email' => $row['email'] !== '' ? $row['email'] : null,
                'category' => $row['kategori'] !== '' ? $row['kategori'] : null,
                'group_name' => $row['grup'] !== '' ? $row['grup'] : null,
                'address' => $row['alamat'] !== '' ? $row['alamat'] : null,
                'notes' => $row['catatan'] !== '' ? $row['catatan'] : null,
            ];
            $validator = Validator::make($attributes, [
                'name' => ['required', 'string', 'max:255'],
                'whatsapp' => ['required', 'string', 'max:30', 'regex:/^(?=.*\\d)[0-9+\\s().-]+$/'],
                'email' => ['nullable', 'email', 'max:255'],
                'category' => ['nullable', 'string', 'max:100'],
                'group_name' => ['nullable', 'string', 'max:150'],
                'address' => ['nullable', 'string', 'max:1000'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ]);

            if ($validator->fails()) {
                $failed[] = ['row' => $rowNumber, 'errors' => $validator->errors()->all()];

                continue;
            }

            $duplicateKey = $this->duplicateKey($attributes['name'], $attributes['whatsapp']);
            if (isset($existing[$duplicateKey])) {
                $failed[] = ['row' => $rowNumber, 'errors' => ['Duplikat tamu dengan nama dan nomor WhatsApp yang sama.']];

                continue;
            }

            $existing[$duplicateKey] = true;
            $valid[] = $attributes;
        }

        $spreadsheet->disconnectWorksheets();

        return ['valid' => $valid, 'failed' => $failed];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    public function removeExistingDuplicates(Invitation $invitation, array $rows): array
    {
        $seen = $this->duplicateKeys($invitation);
        $accepted = [];
        $duplicates = [];

        foreach ($rows as $index => $row) {
            $key = $this->duplicateKey($row['name'], $row['whatsapp']);
            if (isset($seen[$key])) {
                $duplicates[] = ['row' => $index + 1, 'errors' => ['Duplikat yang sudah ditambahkan sejak preview.']];

                continue;
            }

            $seen[$key] = true;
            $accepted[] = $row;
        }

        return [$accepted, $duplicates];
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = $this->spreadsheet(self::TEMPLATE_HEADERS, []);

        return $this->download($spreadsheet, 'template-daftar-tamu.xlsx');
    }

    /**
     * @param  iterable<InvitationGuest>  $guests
     */
    public function downloadGuests(iterable $guests): StreamedResponse
    {
        $rows = [];
        foreach ($guests as $guest) {
            $rows[] = [
                $guest->name,
                $guest->whatsapp,
                $guest->email,
                $guest->category,
                $guest->group_name,
                $guest->address,
                $guest->notes,
                $guest->personalUrl(),
                $guest->delivery_status,
                $guest->rsvp_status,
                $guest->attendee_count,
                $guest->visit_count,
                $guest->checked_in_at?->format('Y-m-d H:i:s'),
            ];
        }

        $spreadsheet = $this->spreadsheet([
            'nama', 'whatsapp', 'email', 'kategori', 'grup', 'alamat', 'catatan',
            'tautan_personal', 'status_pengiriman', 'status_rsvp', 'jumlah_hadir',
            'jumlah_kunjungan', 'check_in',
        ], $rows);

        return $this->download($spreadsheet, 'daftar-tamu.xlsx');
    }

    public function downloadRsvps(Invitation $invitation, array $filters): StreamedResponse
    {
        $guests = $invitation->guests()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('rsvp_status', $status))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('rsvp_name', 'like', '%'.$search.'%')
                    ->orWhere('whatsapp', 'like', '%'.$search.'%');
            }))
            ->orderBy('name')
            ->get();
        $rows = $guests->map(fn (InvitationGuest $guest) => [
            $guest->name,
            $guest->rsvp_name,
            $guest->whatsapp,
            $guest->rsvp_status,
            $guest->attendee_count,
            $guest->rsvp_message,
            $guest->rsvp_submitted_at?->format('Y-m-d H:i:s'),
        ])->all();

        $spreadsheet = $this->spreadsheet([
            'tamu', 'nama_responder', 'whatsapp', 'status_rsvp',
            'jumlah_hadir', 'pesan', 'waktu_respon',
        ], $rows);

        return $this->download($spreadsheet, 'rekap-rsvp.xlsx');
    }

    /**
     * @return array<string, bool>
     */
    private function duplicateKeys(Invitation $invitation): array
    {
        $keys = [];
        foreach ($invitation->guests()->get(['name', 'whatsapp']) as $guest) {
            $keys[$this->duplicateKey($guest->name, $guest->whatsapp)] = true;
        }

        return $keys;
    }

    private function duplicateKey(string $name, string $whatsapp): string
    {
        $digits = preg_replace('/\\D/', '', $whatsapp);
        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return mb_strtolower(trim($name)).'|'.$digits;
    }

    public function normalizedDuplicateKey(string $name, string $whatsapp): string
    {
        return $this->duplicateKey($name, $whatsapp);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function spreadsheet(array $headers, array $rows): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $allRows = array_merge([$headers], $rows);

        foreach ($allRows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $sheet->setCellValueExplicit([$columnIndex + 1, $rowIndex + 1], (string) ($value ?? ''), DataType::TYPE_STRING);
            }
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:'.Coordinate::stringFromColumnIndex(count($headers)).max(1, count($allRows)));

        return $spreadsheet;
    }

    private function download(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
