<?php

use App\Domain\Booking;
use App\Domain\Quotation;
use App\Models\RoomType;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'stays_test') {
    throw new RuntimeException('Use stays_test.');
}
$suite = RoomType::where('slug', 'garden-suite')->firstOrFail()->id;
$wing = RoomType::where('slug', 'garden-wing')->firstOrFail()->id;
[$script,$in,$out,$start] = $argv;
while (microtime(true) < (float) $start) {
    usleep(1000);
}
try {
    $quote = Quotation::offers($suite, $in, $out, Booking::clock());
    $offer = $quote['offers'][0];
    $held = Booking::hold($suite, $offer['id'], $in, $out, $offer['revision_id'], $offer['total_cents']);
    echo json_encode(['status' => 201, 'reservation' => $held]);
} catch (ConflictHttpException $e) {
    echo json_encode(['status' => 409, 'message' => $e->getMessage()]);
}
