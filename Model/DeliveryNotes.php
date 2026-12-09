<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Model;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\DeliveryNotesInterface;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Keeps the notes of each mail keyed by the mail object itself, so they are dropped with it
 *
 * One instance serves the whole process: it must stay a shared instance, or a plugin would write notes another one
 * never reads.
 */
class DeliveryNotes implements DeliveryNotesInterface
{
    /**
     * @param \WeakMap<EmailMessageInterface,list<DeliveryNoteInterface>> $notes An empty map, this instance's own
     */
    public function __construct(private readonly \WeakMap $notes)
    {
    }

    /**
     * @inheritDoc
     */
    public function add(EmailMessageInterface $message, DeliveryNoteInterface $note): void
    {
        $this->notes[$message] = [...$this->of($message), $note];
    }

    /**
     * @inheritDoc
     */
    public function of(EmailMessageInterface $message): array
    {
        return $this->notes[$message] ?? [];
    }
}
