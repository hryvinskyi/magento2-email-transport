<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * What a transport plugin decided about a mail other than sending it as it was addressed; the values are stable
 *
 * @api
 */
enum DeliveryOutcome: string
{
    /**
     * The mail was not handed to a mail server
     */
    case Held = 'held';

    /**
     * The mail was delivered to other recipients than the ones it names
     */
    case Redirected = 'redirected';
}
