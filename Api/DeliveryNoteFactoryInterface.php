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
 * Creates the notes a transport plugin leaves about a mail
 *
 * @api
 */
interface DeliveryNoteFactoryInterface
{
    /**
     * A note that the mail was not handed to a mail server
     *
     * @param string $reason A sentence for people, already translated
     * @return DeliveryNoteInterface
     * @throws \InvalidArgumentException When the reason is empty
     */
    public function held(string $reason): DeliveryNoteInterface;

    /**
     * A note that the mail was delivered to the given addresses instead of the recipients it names
     *
     * @param list<string> $deliveredTo
     * @param string $reason A sentence for people, already translated
     * @return DeliveryNoteInterface
     * @throws \InvalidArgumentException When no address is given or the reason is empty
     */
    public function redirected(array $deliveredTo, string $reason): DeliveryNoteInterface;
}
