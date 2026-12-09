<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Test\Unit\Model\Data;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Model\Data\DeliveryNote;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A note about a mail cannot say something impossible: a redirect names where the mail went, a hold names nobody, and
 * either one says why
 */
class DeliveryNoteTest extends TestCase
{
    /**
     * @return array<string, array{DeliveryOutcome, string, list<string>}>
     */
    public static function impossibleNotes(): array
    {
        return [
            'a redirect that names nowhere' => [DeliveryOutcome::Redirected, 'Redirected on staging.', []],
            'a hold that names where the mail went' => [DeliveryOutcome::Held, 'Held.', ['qa@example.com']],
            'a note without a reason' => [DeliveryOutcome::Held, '  ', []],
        ];
    }

    /**
     * @param DeliveryOutcome $outcome
     * @param string $reason
     * @param list<string> $deliveredTo
     */
    #[DataProvider('impossibleNotes')]
    public function testAnImpossibleNoteIsRefused(DeliveryOutcome $outcome, string $reason, array $deliveredTo): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DeliveryNote($outcome, $reason, $deliveredTo);
    }
}
