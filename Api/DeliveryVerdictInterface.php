<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Api;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;

/**
 * Which of the notes left about a mail decides what became of it, so every module that reads the notes reaches the
 * same verdict
 *
 * A held mail was handed to no mail server, so the first hold decides, whatever was noted before or after it. Without
 * a hold, the first redirect decides: the mail went out, to other recipients. Without either, no note decides and the
 * mail went out as it was addressed.
 *
 * @api
 */
interface DeliveryVerdictInterface
{
    /**
     * The note that decides what became of the mail
     *
     * @param list<DeliveryNoteInterface> $notes The notes left about one mail, in the order they were added
     * @return DeliveryNoteInterface|null Null for a mail that went out as it was addressed
     */
    public function decisive(array $notes): ?DeliveryNoteInterface;
}
