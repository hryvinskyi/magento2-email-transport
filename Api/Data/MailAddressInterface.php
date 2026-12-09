<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * One address a mail names, in the one spelling it is compared by
 *
 * @api
 */
interface MailAddressInterface
{
    /**
     * The address, trimmed and in lower case
     *
     * @return string Never empty
     */
    public function getEmail(): string;

    /**
     * The display name given with the address, or null when none was given or it was blank
     *
     * @return string|null
     */
    public function getName(): ?string;
}
