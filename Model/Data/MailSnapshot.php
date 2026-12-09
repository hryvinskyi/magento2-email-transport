<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Model\Data;

use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAttachmentInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailBodyInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailSnapshotInterface;

/**
 * A mail as it was read; created through its generated factory with the arguments "from", "to", "cc", "bcc",
 * "replyTo", "subject", "attachments" and "body"
 */
class MailSnapshot implements MailSnapshotInterface
{
    /**
     * @param list<MailAddressInterface> $from
     * @param list<MailAddressInterface> $to
     * @param list<MailAddressInterface> $cc
     * @param list<MailAddressInterface> $bcc
     * @param list<MailAddressInterface> $replyTo
     * @param string $subject
     * @param list<MailAttachmentInterface> $attachments
     * @param MailBodyInterface|null $body
     */
    public function __construct(
        private readonly array $from,
        private readonly array $to,
        private readonly array $cc,
        private readonly array $bcc,
        private readonly array $replyTo,
        private readonly string $subject,
        private readonly array $attachments,
        private readonly ?MailBodyInterface $body = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFrom(): array
    {
        return $this->from;
    }

    /**
     * @inheritDoc
     */
    public function getTo(): array
    {
        return $this->to;
    }

    /**
     * @inheritDoc
     */
    public function getCc(): array
    {
        return $this->cc;
    }

    /**
     * @inheritDoc
     */
    public function getBcc(): array
    {
        return $this->bcc;
    }

    /**
     * @inheritDoc
     */
    public function getReplyTo(): array
    {
        return $this->replyTo;
    }

    /**
     * @inheritDoc
     */
    public function getSubject(): string
    {
        return $this->subject;
    }

    /**
     * @inheritDoc
     */
    public function getBody(): ?MailBodyInterface
    {
        return $this->body;
    }

    /**
     * @inheritDoc
     */
    public function getAttachments(): array
    {
        return $this->attachments;
    }
}
