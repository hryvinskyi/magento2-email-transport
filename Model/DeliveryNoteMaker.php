<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Model;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;

/**
 * Creates delivery notes through the generated factory, so the note's constructor is never a contract of the modules
 * that create notes
 */
class DeliveryNoteMaker implements DeliveryNoteFactoryInterface
{
    /**
     * @param DeliveryNoteInterfaceFactory $noteFactory
     */
    public function __construct(private readonly DeliveryNoteInterfaceFactory $noteFactory)
    {
    }

    /**
     * @inheritDoc
     */
    public function held(string $reason): DeliveryNoteInterface
    {
        return $this->noteFactory->create(['outcome' => DeliveryOutcome::Held, 'reason' => $reason]);
    }

    /**
     * @inheritDoc
     */
    public function redirected(array $deliveredTo, string $reason): DeliveryNoteInterface
    {
        return $this->noteFactory->create([
            'outcome' => DeliveryOutcome::Redirected,
            'reason' => $reason,
            'deliveredTo' => $deliveredTo,
        ]);
    }
}
