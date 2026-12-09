<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * How a file is attached to a mail: as a file of its own, or shown inside the body; the values are stable and may be
 * stored
 *
 * @api
 */
enum AttachmentDisposition: string
{
    case Attachment = 'attachment';
    case Inline = 'inline';
}
