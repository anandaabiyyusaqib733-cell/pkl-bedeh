<?php

use App\Models\User;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Services\AttendancePermitService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

$basePath = dirname(__DIR__, 2);

require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$reviewerId = (int) ($argv[1] ?? 0);
$permitId = (int) ($argv[2] ?? 0);
$decision = (string) ($argv[3] ?? '');
$gateFile = (string) ($argv[4] ?? '');
$deadline = microtime(true) + 15;

while (! is_file($gateFile) && microtime(true) < $deadline) {
    usleep(10000);
}

if (! is_file($gateFile)) {
    fwrite(STDOUT, json_encode(['ok' => false, 'error' => 'start_gate_timeout']).PHP_EOL);
    exit(1);
}

$reviewer = User::query()->findOrFail($reviewerId);
$permit = AttendancePermitRequest::query()->findOrFail($permitId);

try {
    $app->make(AttendancePermitService::class)->review(
        $reviewer,
        $permit,
        $decision,
        $decision === AttendancePermitRequest::STATUS_REJECTED ? 'Concurrent rejection test.' : null,
    );
} catch (ValidationException) {
    fwrite(STDOUT, json_encode(['ok' => false, 'error' => 'already_processed']).PHP_EOL);
    exit(0);
}

fwrite(STDOUT, json_encode(['ok' => true, 'permit_id' => $permit->getKey()]).PHP_EOL);
