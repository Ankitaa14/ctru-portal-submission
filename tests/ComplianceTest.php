<?php

use PHPUnit\Framework\TestCase;

class ComplianceTest extends TestCase
{
    public function testLateDispatchAfter24Hours()
    {
        $occurredAt = new DateTime('2026-12-01 10:00:00');
        $reportedAt = new DateTime('2026-12-02 11:00:00');

        $delaySeconds = $reportedAt->getTimestamp()
            - $occurredAt->getTimestamp();

        $complianceStatus = ($delaySeconds > 86400)
            ? 'LATE_DISPATCH'
            : 'ON_TIME';

        $this->assertEquals('LATE_DISPATCH', $complianceStatus);
    }
    public function testExactly24HoursIsOnTime()
{
    $occurredAt = new DateTime('2026-12-01 10:00:00');
    $reportedAt = new DateTime('2026-12-02 10:00:00');

    $delaySeconds = $reportedAt->getTimestamp()
        - $occurredAt->getTimestamp();

    $complianceStatus = ($delaySeconds > 86400)
        ? 'LATE_DISPATCH'
        : 'ON_TIME';

    $this->assertEquals('ON_TIME', $complianceStatus);
}
}