<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * A mail as it was when it was read: its addresses by header, its subject, its body and the files it carries
 *
 * A later change to the mail, such as a plugin rewriting its recipients, does not change a snapshot taken before it.
 *
 * @api
 */
interface MailSnapshotInterface
{
    /**
     * The addresses of the From header
     *
     * @return list<MailAddressInterface>
     */
    public function getFrom(): array;

    /**
     * The addresses of the To header
     *
     * @return list<MailAddressInterface>
     */
    public function getTo(): array;

    /**
     * The addresses of the Cc header
     *
     * @return list<MailAddressInterface>
     */
    public function getCc(): array;

    /**
     * The addresses of the Bcc header
     *
     * @return list<MailAddressInterface>
     */
    public function getBcc(): array;

    /**
     * The addresses of the Reply-To header
     *
     * @return list<MailAddressInterface>
     */
    public function getReplyTo(): array;

    /**
     * The subject line; empty when the mail has none
     *
     * @return string
     */
    public function getSubject(): string;

    /**
     * The text the reader of the mail sees, or null when the mail has no body that could be read
     *
     * A body whose text comes from a stream that cannot be rewound is not read, so the transport still sends it whole;
     * such a mail has no body here.
     *
     * @return MailBodyInterface|null
     */
    public function getBody(): ?MailBodyInterface;

    /**
     * Every file the mail carries, in the order the mail holds them
     *
     * @return list<MailAttachmentInterface>
     */
    public function getAttachments(): array;
}
