<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Model;

use Hryvinskyi\EmailTransport\Api\FailureReasonInterface;

/**
 * Names every cause of a transport failure, outermost first, each once
 */
class FailureReason implements FailureReasonInterface
{
    private const string SEPARATOR = ' — ';

    /**
     * @inheritDoc
     */
    public function describe(\Throwable $failure): string
    {
        $messages = [];
        for ($cause = $failure; $cause !== null; $cause = $cause->getPrevious()) {
            $message = $cause->getMessage();
            if (trim($message) === '' || in_array($message, $messages, true)) {
                continue;
            }
            $messages[] = $message;
        }

        return implode(self::SEPARATOR, $messages);
    }
}
