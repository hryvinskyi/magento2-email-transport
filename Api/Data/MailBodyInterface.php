<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * The text a mail's reader sees, decoded, with what kind of text it is
 *
 * @api
 */
interface MailBodyInterface
{
    /**
     * The decoded text, as it was given to the mail, not its encoded form on the wire
     *
     * @return string
     */
    public function getContent(): string;

    /**
     * Whether the text is HTML or plain text
     *
     * @return BodyType
     */
    public function getType(): BodyType;
}
