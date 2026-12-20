<?php

namespace Tests\Unit;

use App\Modules\Attendance\Services\DailyMotivationService;
use InvalidArgumentException;
use JsonException;
use PHPUnit\Framework\TestCase;

class DailyMotivationServiceTest extends TestCase
{
    /**
     * @throws JsonException
     */
    public function test_message_bank_contains_all_valid_unique_workbook_entries(): void
    {
        $bank = $this->messageBank();

        $this->assertSame(1, $bank['schema_version']);
        $this->assertSame(35, $bank['student_slot_count']);
        $this->assertSame(120, $bank['day_slot_count']);

        $allIds = [];
        $allMessages = [];
        $invalidEntries = 0;

        foreach (['check_in', 'check_out'] as $attendanceType) {
            $invalidEntries += count($bank[$attendanceType]) === 35 ? 0 : 1;
            $categoryCounts = [];
            $typeIds = [];
            $typeMessages = [];

            foreach ($bank[$attendanceType] as $slot) {
                $invalidEntries += count($slot) === 120 ? 0 : 1;

                foreach ($slot as $entry) {
                    if (
                        ! is_array($entry)
                        || array_keys($entry) !== ['id', 'category', 'language', 'message']
                        || ! is_string($entry['id'] ?? null)
                        || trim($entry['id']) === ''
                        || ! is_string($entry['category'] ?? null)
                        || trim($entry['category']) === ''
                        || ! in_array($entry['language'] ?? null, ['ID', 'ID-EN', 'EN'], true)
                        || ! is_string($entry['message'] ?? null)
                        || trim($entry['message']) === ''
                        || str_word_count($entry['message']) < 18
                        || str_word_count($entry['message']) > 35
                    ) {
                        $invalidEntries++;

                        continue;
                    }

                    $categoryCounts[$entry['category']] = ($categoryCounts[$entry['category']] ?? 0) + 1;
                    $typeIds[] = $entry['id'];
                    $typeMessages[] = $entry['message'];
                }
            }

            $invalidEntries += count($typeIds) === 4200 ? 0 : 1;
            $categoryTotals = array_values($categoryCounts);
            sort($categoryTotals);
            $invalidEntries += $categoryTotals === array_fill(0, 10, 420) ? 0 : 1;
            $allIds = [...$allIds, ...$typeIds];
            $allMessages = [...$allMessages, ...$typeMessages];
        }

        $this->assertSame(0, $invalidEntries);
        $this->assertCount(4200, array_unique(array_slice($allIds, 0, 4200)));
        $this->assertCount(4200, array_unique(array_slice($allIds, 4200)));
        $this->assertCount(8400, array_unique($allIds));
        $this->assertCount(8400, array_unique($allMessages));
    }

    public function test_selection_is_stable_and_uses_each_active_day_slot_without_repeating(): void
    {
        $service = new DailyMotivationService;
        $checkInMessages = [];
        $checkOutMessages = [];

        for ($activeDayNumber = 1; $activeDayNumber <= 120; $activeDayNumber++) {
            $checkInMessages[] = $service->forAttendance(123, 'check_in', $activeDayNumber)['message'];
            $checkOutMessages[] = $service->forAttendance(123, 'check_out', $activeDayNumber)['message'];
        }

        $this->assertCount(120, array_unique($checkInMessages));
        $this->assertCount(120, array_unique($checkOutMessages));
        $this->assertCount(240, array_unique([...$checkInMessages, ...$checkOutMessages]));
        $this->assertSame(
            $service->forAttendance(123, 'check_in', 45),
            (new DailyMotivationService)->forAttendance(123, 'check_in', 45),
        );
    }

    public function test_student_profile_id_maps_to_a_stable_personalized_slot(): void
    {
        $service = new DailyMotivationService;
        $sameStudent = $service->forAttendance(123, 'check_in', 1);
        $messages = [];

        for ($studentProfileId = 1; $studentProfileId <= 100; $studentProfileId++) {
            $messages[] = $service->forAttendance($studentProfileId, 'check_in', 1)['message'];
        }

        $this->assertSame($sameStudent, (new DailyMotivationService)->forAttendance(123, 'check_in', 1));
        $this->assertGreaterThan(1, count(array_unique($messages)));
    }

    public function test_check_in_and_check_out_return_separate_messages_and_context(): void
    {
        $service = new DailyMotivationService;
        $checkIn = $service->forAttendance(123, 'check_in', 1);
        $checkOut = $service->forAttendance(123, 'check_out', 1);

        $this->assertSame('Check-in Berhasil', $checkIn['title']);
        $this->assertSame('Lanjutkan', $checkIn['button_label']);
        $this->assertSame('Check-out Berhasil', $checkOut['title']);
        $this->assertSame('Selesai', $checkOut['button_label']);
        $this->assertNotSame($checkIn['message'], $checkOut['message']);
        $this->assertSame(['title', 'message', 'button_label'], array_keys($checkIn));
    }

    public function test_message_bank_wraps_after_the_available_120_active_days(): void
    {
        $service = new DailyMotivationService;

        $this->assertSame(
            $service->forAttendance(123, 'check_in', 1),
            $service->forAttendance(123, 'check_in', 121),
        );
    }

    public function test_unsupported_attendance_type_is_rejected(): void
    {
        $service = new DailyMotivationService;

        $this->expectException(InvalidArgumentException::class);
        $service->forAttendance(123, 'break', 1);
    }

    public function test_non_positive_student_profile_id_is_rejected(): void
    {
        $service = new DailyMotivationService;

        $this->expectException(InvalidArgumentException::class);
        $service->forAttendance(0, 'check_in', 1);
    }

    public function test_non_positive_active_day_number_is_rejected(): void
    {
        $service = new DailyMotivationService;

        $this->expectException(InvalidArgumentException::class);
        $service->forAttendance(123, 'check_in', 0);
    }

    /**
     * @return array{
     *     schema_version: int,
     *     student_slot_count: int,
     *     day_slot_count: int,
     *     check_in: list<list<array{id: string, category: string, language: string, message: string}>>,
     *     check_out: list<list<array{id: string, category: string, language: string, message: string}>>
     * }
     *
     * @throws JsonException
     */
    private function messageBank(): array
    {
        $path = dirname(__DIR__, 2).'/app/Modules/Attendance/Data/daily-motivation.json';
        $json = file_get_contents($path);
        $this->assertIsString($json);

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
