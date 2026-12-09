<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Model;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Api\DeliveryVerdictInterface;

/**
 * The first hold, else the first redirect, else no note
 */
class DeliveryVerdict implements DeliveryVerdictInterface
{
    /**
     * @inheritDoc
     */
    public function decisive(array $notes): ?DeliveryNoteInterface
    {
        return $this->first($notes, DeliveryOutcome::Held) ?? $this->first($notes, DeliveryOutcome::Redirected);
    }

    /**
     * The first note of the given outcome
     *
     * @param list<DeliveryNoteInterface> $notes
     * @param DeliveryOutcome $outcome
     * @return DeliveryNoteInterface|null
     */
    private function first(array $notes, DeliveryOutcome $outcome): ?DeliveryNoteInterface
    {
        foreach ($notes as $note) {
            if ($note->getOutcome() === $outcome) {
                return $note;
            }
        }

        return null;
    }
}
