<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Model\Data;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;

/**
 * A note about a mail that cannot say something impossible: a redirect names where the mail went, a hold names
 * nobody, and either one says why
 *
 * Created only through DeliveryNoteFactoryInterface, so its constructor stays private to this module.
 */
class DeliveryNote implements DeliveryNoteInterface
{
    /**
     * @param DeliveryOutcome $outcome
     * @param string $reason
     * @param list<string> $deliveredTo
     * @throws \InvalidArgumentException When the note is impossible
     */
    public function __construct(
        private readonly DeliveryOutcome $outcome,
        private readonly string $reason,
        private readonly array $deliveredTo = []
    ) {
        if (trim($reason) === '') {
            throw new \InvalidArgumentException('A delivery note says why.');
        }
        if (($outcome === DeliveryOutcome::Redirected) === ($deliveredTo === [])) {
            throw new \InvalidArgumentException(
                'A redirected mail names where it went, and a held mail names nobody.'
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getOutcome(): DeliveryOutcome
    {
        return $this->outcome;
    }

    /**
     * @inheritDoc
     */
    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * @inheritDoc
     */
    public function getDeliveredTo(): array
    {
        return $this->deliveredTo;
    }
}
