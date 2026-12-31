<?php

use App\Domain\Cancellation;

beforeEach(function () {
    $this->rules = ['tiers' => [['days' => 21, 'refund_bps' => 10000], ['days' => 7, 'refund_bps' => 6500], ['days' => 2, 'refund_bps' => 2500], ['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 12, 'grace_threshold_hours' => 48];
});
it('exact cutoff instants use property timezone', function () {
    $anchor = Cancellation::anchor('2027-02-28');
    $this->assertSame('2027-02-28T07:00:00+00:00', $anchor->toIso8601String());
    foreach ([[21, 10000, 6500], [7, 6500, 2500], [2, 2500, 0], [0, 0, 0]] as [$days,$before,$at]) {
        $cut = $anchor->subHours($days * 24);
        $this->assertSame($before, Cancellation::evaluate($this->rules, '2027-02-28', $cut->subSecond())['refund_bps']);
        $this->assertSame($at, Cancellation::evaluate($this->rules, '2027-02-28', $cut)['refund_bps']);
        $this->assertSame($at, Cancellation::evaluate($this->rules, '2027-02-28', $cut->addSecond())['refund_bps']);
    }
});
it('grace threshold and exact grace expiry', function () {
    $anchor = Cancellation::anchor('2027-02-28');
    $booked = $anchor->subHours(48);
    $this->assertTrue(Cancellation::evaluate($this->rules, '2027-02-28', $booked, $booked)['grace_active']);
    $this->assertFalse(Cancellation::evaluate($this->rules, '2027-02-28', $booked->addSecond(), $booked->addSecond())['grace_eligible']);
    $this->assertSame(10000, Cancellation::evaluate($this->rules, '2027-02-28', $booked->addHours(12)->subSecond(), $booked)['refund_bps']);
    $this->assertSame(0, Cancellation::evaluate($this->rules, '2027-02-28', $booked->addHours(12), $booked)['refund_bps']);
});
it('display advancement does not reduce refund', function () {
    $end = Cancellation::anchor('2027-02-28')->subHours(21 * 24);
    $result = Cancellation::evaluate($this->rules, '2027-02-28', $end->subHour());
    $this->assertSame(10000, $result['refund_bps']);
    $this->assertSame(6500, $result['display_tier']['refund_bps']);
});
it('DocumentedDisplayAndRiskFreeGrace', function () {
    $rules = ['tiers' => [['days' => 30, 'refund_bps' => 10000], ['days' => 14, 'refund_bps' => 5000], ['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72];
    $anchor = Cancellation::anchor('2027-03-10');
    $far = Cancellation::evaluate($rules, '2027-03-10', $anchor->subDays(40));
    $this->assertFalse($far['grace_visible']);
    $this->assertSame('full_refund', $far['display_tier']['tone']);
    $this->assertSame('standard', $far['urgency']);
    $end = $anchor->subDays(30);
    $close = Cancellation::evaluate($rules, '2027-03-10', $end->subHour());
    $this->assertTrue($close['display_advanced']);
    $this->assertTrue($close['grace_visible']);
    $this->assertSame('none', $close['urgency']);
    $this->assertSame(10000, $close['refund_bps']);
    $this->assertSame('partial_refund', $close['display_tier']['tone']);
    $late = Cancellation::evaluate($rules, '2027-03-10', $anchor->subDays(2));
    $this->assertFalse($late['grace_visible']);
    $this->assertSame('non_refundable', $late['display_tier']['tone']);
    $this->assertSame($anchor->subDays(14)->toIso8601String(), $late['display_tier']['display_cutoff_at']);
    $equal = Cancellation::evaluate($rules, '2027-03-10', $anchor->subHours(72));
    $this->assertTrue($equal['grace_visible']);
    $before = Cancellation::evaluate($rules, '2027-03-10', $anchor->subHours(72)->addSecond());
    $this->assertFalse($before['grace_eligible']);
    $strict = Cancellation::evaluate(['tiers' => [['days' => 0, 'refund_bps' => 0]], 'grace_hours' => 24, 'grace_threshold_hours' => 72], '2027-03-10', $anchor->subDays(5));
    $this->assertTrue($strict['grace_visible']);
    $this->assertCount(1, $strict['timeline']);
    $booked = $anchor->subDays(5);
    $active = Cancellation::evaluate($rules, '2027-03-10', $booked->addHours(23), $booked);
    $this->assertTrue($active['grace_active']);
    $this->assertSame(10000, $active['refund_bps']);
    $this->assertSame($booked->addHours(24)->toIso8601String(), $active['grace_ends_at']);
    $expired = Cancellation::evaluate($rules, '2027-03-10', $booked->addHours(24), $booked);
    $this->assertFalse($expired['grace_active']);
    $this->assertFalse($expired['grace_visible']);
    $this->assertSame(0, $expired['refund_bps']);
});
