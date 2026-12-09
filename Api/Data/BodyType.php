<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * What kind of text the body of a mail is; the values are stable and may be stored
 *
 * @api
 */
enum BodyType: string
{
    case Html = 'html';
    case Plain = 'plain';
}
