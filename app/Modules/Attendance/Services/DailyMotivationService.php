<?php

namespace App\Modules\Attendance\Services;

use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

class DailyMotivationService
{
    /**
     * @var array{
     *     schema_version: int,
     *     student_slot_count: int,
     *     day_slot_count: int,
     *     check_in: list<list<array{id: string, category: string, language: string, message: string}>>,
     *     check_out: list<list<array{id: string, category: string, language: string, message: string}>>
     * }|null
     */
    private static ?array $bank = null;

    /**
     * @return array{title: string, message: string, button_label: string}
     */
    public function forAttendance(
        int $studentProfileId,
        string $attendanceType,
        int $activeDayNumber,
    ): array {
        [$bankKey, $title, $buttonLabel] = match ($attendanceType) {
            'check_in' => ['check_in', 'Check-in Berhasil', 'Lanjutkan'],
            'check_out' => ['check_out', 'Check-out Berhasil', 'Selesai'],
            default => throw new InvalidArgumentException('Unsupported attendance type for daily motivation.'),
        };

        if ($studentProfileId < 1 || $activeDayNumber < 1) {
            throw new InvalidArgumentException('Daily motivation requires a valid student and active day number.');
        }

        $bank = $this->messageBank();
        $studentSlot = $this->studentSlot($studentProfileId, $bank['student_slot_count']);
        $daySlot = (($activeDayNumber - 1) % $bank['day_slot_count']) + 1;
        $entry = $bank[$bankKey][$studentSlot - 1][$daySlot - 1] ?? null;

        if (! is_array($entry) || ! is_string($entry['message'] ?? null) || trim($entry['message']) === '') {
            throw new UnexpectedValueException('Daily motivation message bank entry is missing or invalid.');
        }

        return [
            'title' => $title,
            'message' => $entry['message'],
            'button_label' => $buttonLabel,
        ];
    }

    private function studentSlot(int $studentProfileId, int $slotCount): int
    {
        $stableHash = hash('sha256', 'pkl-bedeh-daily-motivation-slot-v1:'.$studentProfileId);
        $slotValue = hexdec(substr($stableHash, 0, 7));

        return ($slotValue % $slotCount) + 1;
    }

    /**
     * @return array{
     *     schema_version: int,
     *     student_slot_count: int,
     *     day_slot_count: int,
     *     check_in: list<list<array{id: string, category: string, language: string, message: string}>>,
     *     check_out: list<list<array{id: string, category: string, language: string, message: string}>>
     * }
     */
    private function messageBank(): array
    {
        if (self::$bank !== null) {
            return self::$bank;
        }

        $path = dirname(__DIR__).DIRECTORY_SEPARATOR.'Data'.DIRECTORY_SEPARATOR.'daily-motivation.json';
        if (! is_file($path)) {
            throw new RuntimeException('Daily motivation message bank file is missing.');
        }

        $json = file_get_contents($path);
        if ($json === false) {
            throw new RuntimeException('Daily motivation message bank file could not be read.');
        }

        $bank = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (
            ! is_array($bank)
            || ($bank['schema_version'] ?? null) !== 1
            || ! is_int($bank['student_slot_count'] ?? null)
            || $bank['student_slot_count'] < 1
            || ! is_int($bank['day_slot_count'] ?? null)
            || $bank['day_slot_count'] < 1
            || ! is_array($bank['check_in'] ?? null)
            || ! is_array($bank['check_out'] ?? null)
        ) {
            throw new UnexpectedValueException('Daily motivation message bank has an invalid structure.');
        }

        return self::$bank = $bank;
    }
}
