<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api;

use Hryvinskyi\EmailTransport\Api\Data\MailSnapshotInterface;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Reads a mail into a snapshot: its addresses by header, its subject, the text its reader sees and the files it
 * carries
 *
 * The body is the first HTML text found walking the parts depth-first, else the first plain text; a file part and a
 * part marked as an attachment are never the body. A header entry without an address names nobody and is left out.
 * A mail whose parts cannot be walked yields its addresses and subject, and no body and no attachments.
 *
 * @api
 */
interface MessageReaderInterface
{
    /**
     * The mail as it is now
     *
     * @param EmailMessageInterface $message
     * @return MailSnapshotInterface
     */
    public function read(EmailMessageInterface $message): MailSnapshotInterface;
}
