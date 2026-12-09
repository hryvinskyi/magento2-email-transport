<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Plugin;

use Hryvinskyi\EmailTransport\Api\DeliveryNoteFactoryInterface;
use Hryvinskyi\EmailTransport\Api\DeliveryNotesInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\TransportInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Notes a mail as held while the store has email sending turned off
 *
 * While "Disable Email Communications" is on, the store's own plugin on the transport hands the mail to nobody and
 * reports no error; this note is how a plugin further out learns the mail did not leave. The setting is read the way
 * the store reads it at send time: for the current store view. A mail of another message type gets no note, and a
 * note that cannot be written is logged and never stops the mail.
 */
class NoteSendingTurnedOff
{
    private const string XML_PATH_DISABLE = 'system/smtp/disable';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param DeliveryNotesInterface $notes
     * @param DeliveryNoteFactoryInterface $noteFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly DeliveryNotesInterface $notes,
        private readonly DeliveryNoteFactoryInterface $noteFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Leave a held note on the transport's mail while sending is turned off
     *
     * @param TransportInterface $subject
     * @return void
     */
    public function beforeSendMessage(TransportInterface $subject): void
    {
        try {
            $message = $subject->getMessage();
            if ($message instanceof EmailMessageInterface
                && $this->scopeConfig->isSetFlag(self::XML_PATH_DISABLE, ScopeInterface::SCOPE_STORE)
            ) {
                $this->notes->add($message, $this->noteFactory->held((string) __(
                    'Email sending is turned off in Stores > Configuration > Advanced > System > Mail Sending Settings.'
                )));
            }
        } catch (\Throwable $exception) {
            $this->logger->error('The email could not be noted as held.', ['exception' => $exception]);
        }
    }
}
