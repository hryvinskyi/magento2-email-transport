<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * What a transport plugin decided about a mail other than sending it as it was addressed, for a plugin further out to
 * read
 *
 * A note is valid by construction: a redirect names where the mail went, a hold names nobody, and both say why.
 *
 * @api
 */
interface DeliveryNoteInterface
{
    /**
     * What was decided about the mail
     *
     * @return DeliveryOutcome
     */
    public function getOutcome(): DeliveryOutcome;

    /**
     * Why, as a sentence for people, already translated
     *
     * @return string Never empty
     */
    public function getReason(): string;

    /**
     * The addresses the mail was delivered to instead of its recipients; empty for a held mail
     *
     * @return list<string>
     */
    public function getDeliveredTo(): array;
}
