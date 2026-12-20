<?php

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Services\AttendanceCorrectionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

$basePath = dirname(__DIR__, 2);

require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$reviewerId = (int) ($argv[1] ?? 0);
$correctionId = (int) ($argv[2] ?? 0);
$gateFile = $argv[3] ?? '';
$deadline = microtime(true) + 15;

while (! is_file($gateFile) && microtime(true) < $deadline) {
    usleep(10000);
}

if (! is_file($gateFile)) {
    fwrite(STDOUT, json_encode(['ok' => false, 'error' => 'start_gate_timeout']).PHP_EOL);
    exit(1);
}

$reviewer = User::query()->findOrFail($reviewerId);
$correction = AttendanceCorrectionRequest::query()->findOrFail($correctionId);

try {
    $app->make(AttendanceCorrectionService::class)
        ->reject($reviewer, $correction, 'Concurrent rejection test.');
    fwrite(STDOUT, json_encode(['ok' => true, 'request_id' => $correction->getKey()]).PHP_EOL);
} catch (ValidationException) {
    fwrite(STDOUT, json_encode(['ok' => false, 'error' => 'already_processed']).PHP_EOL);
    exit(0);
}
