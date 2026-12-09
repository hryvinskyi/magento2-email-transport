<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Model\Data;

use Hryvinskyi\EmailTransport\Api\Data\BodyType;
use Hryvinskyi\EmailTransport\Api\Data\MailBodyInterface;

/**
 * The decoded text of a mail with its kind; created through its generated factory with the arguments "content" and
 * "type"
 */
class MailBody implements MailBodyInterface
{
    /**
     * @param string $content
     * @param BodyType $type
     */
    public function __construct(
        private readonly string $content,
        private readonly BodyType $type
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * @inheritDoc
     */
    public function getType(): BodyType
    {
        return $this->type;
    }
}
