<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api;

/**
 * Why a mail transport refused a mail, in words an admin can act on
 *
 * A transport usually wraps the mail server's answer in an exception of its own whose text says only that sending
 * failed, so every cause in the chain is named, outermost first, joined by " — ". A message that is empty, or that an
 * outer cause already said word for word, is left out.
 *
 * @api
 */
interface FailureReasonInterface
{
    /**
     * The reason a mail failed with the given exception
     *
     * @param \Throwable $failure
     * @return string Empty when no cause in the chain has a message
     */
    public function describe(\Throwable $failure): string;
}
