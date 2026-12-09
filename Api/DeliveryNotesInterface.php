<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * The notes transport plugins left about each mail, so a plugin further out reads what an inner one decided without
 * either naming the other
 *
 * Notes belong to the mail object: they live exactly as long as it does, and two mails never share them. The
 * transport hands the same mail object to every plugin of one send, so each of them reads and writes the same notes.
 *
 * @api
 */
interface DeliveryNotesInterface
{
    /**
     * Leave a note about the mail
     *
     * @param EmailMessageInterface $message
     * @param DeliveryNoteInterface $note
     * @return void
     */
    public function add(EmailMessageInterface $message, DeliveryNoteInterface $note): void;

    /**
     * The notes left about the mail, in the order they were added; empty when there are none
     *
     * @param EmailMessageInterface $message
     * @return list<DeliveryNoteInterface>
     */
    public function of(EmailMessageInterface $message): array;
}
