<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Test\Unit\Model;

use Hryvinskyi\EmailTransport\Model\FailureReason;
use PHPUnit\Framework\TestCase;

/**
 * The reason given for a mail the transport refused names every cause, outermost first, each once
 */
class FailureReasonTest extends TestCase
{
    public function testTheServerAnswerAWrapperHidesFollowsTheWrappersOwnText(): void
    {
        $failure = new \RuntimeException(
            'Transport error: Unable to send mail at this time.',
            0,
            new \RuntimeException('550 mailbox unavailable')
        );

        self::assertSame(
            'Transport error: Unable to send mail at this time. — 550 mailbox unavailable',
            (new FailureReason())->describe($failure)
        );
    }

    public function testRepeatedAndEmptyMessagesOfTheChainAreLeftOut(): void
    {
        $failure = new \RuntimeException(
            'Unable to send mail.',
            0,
            new \RuntimeException('', 0, new \RuntimeException(
                'Connection refused',
                0,
                new \RuntimeException('Unable to send mail.', 0, new \RuntimeException('  '))
            ))
        );

        self::assertSame('Unable to send mail. — Connection refused', (new FailureReason())->describe($failure));
    }
}
