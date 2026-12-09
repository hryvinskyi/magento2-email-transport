<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Test\Unit\Model\Data;

use Hryvinskyi\EmailTransport\Model\Data\MailAddress;
use PHPUnit\Framework\TestCase;

/**
 * An address is kept in the one spelling it is compared by, and an address that names no mailbox does not exist
 */
class MailAddressTest extends TestCase
{
    public function testAnAddressIsTrimmedAndLowerCasedAndItsNameKept(): void
    {
        $address = new MailAddress("  Jane.Doe@Example.COM \n", 'Jane Doe');

        self::assertSame('jane.doe@example.com', $address->getEmail());
        self::assertSame('Jane Doe', $address->getName());
    }

    public function testABlankNameIsNoName(): void
    {
        $address = new MailAddress('jane@example.com', '   ');

        self::assertNull($address->getName());
    }

    public function testABlankAddressIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MailAddress('   ', 'Jane Doe');
    }
}
