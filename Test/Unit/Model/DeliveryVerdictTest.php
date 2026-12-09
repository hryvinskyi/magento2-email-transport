<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Test\Unit\Model;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Model\Data\DeliveryNote;
use Hryvinskyi\EmailTransport\Model\DeliveryVerdict;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The note that decides what became of a mail: the first hold, whatever was noted before or after it; else the first
 * redirect; else none, and the mail went out as it was addressed
 */
class DeliveryVerdictTest extends TestCase
{
    /**
     * @return array<string, array{list<DeliveryNote>, int|null}>
     */
    public static function notes(): array
    {
        $redirected = new DeliveryNote(DeliveryOutcome::Redirected, 'Mail goes to the QA mailbox.', ['qa@example.com']);
        $otherRedirect = new DeliveryNote(DeliveryOutcome::Redirected, 'Mail goes to staging.', ['staging@shop.test']);
        $held = new DeliveryNote(DeliveryOutcome::Held, 'Email sending is turned off.');
        $otherHold = new DeliveryNote(DeliveryOutcome::Held, 'The recipient is not on the allowlist.');

        return [
            'no note: no verdict, the mail went out as it was addressed' => [[], null],
            'a hold noted after a redirect wins, and of two holds the first' => [
                [$redirected, $held, $otherHold],
                1,
            ],
            'of two redirects the first' => [[$redirected, $otherRedirect], 0],
        ];
    }

    /**
     * @param list<DeliveryNote> $notes
     * @param int|null $decisive The position of the deciding note, or null for none
     */
    #[DataProvider('notes')]
    public function testTheNoteThatDecidesWhatBecameOfTheMail(array $notes, ?int $decisive): void
    {
        self::assertSame(
            $decisive === null ? null : $notes[$decisive],
            (new DeliveryVerdict())->decisive($notes)
        );
    }
}
