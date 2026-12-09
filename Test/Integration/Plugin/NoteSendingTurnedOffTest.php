<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Test\Integration\Plugin;

use Hryvinskyi\EmailTransport\Api\Data\DeliveryNoteInterface;
use Hryvinskyi\EmailTransport\Api\Data\DeliveryOutcome;
use Hryvinskyi\EmailTransport\Api\DeliveryNotesInterface;
use Magento\Framework\Mail\AddressFactory;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\EmailMessageInterfaceFactory;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use Magento\Framework\Mail\MimePartInterfaceFactory;
use Magento\Framework\Mail\TransportInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Mail\TransportInterfaceMock;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * While the store has email sending turned off, every mail handed to the transport carries a note that it was held,
 * written before the store's own switch skips it; while sending is on, a mail carries no such note
 */
class NoteSendingTurnedOffTest extends TestCase
{
    /**
     * @var ObjectManager
     */
    private ObjectManager $objects;

    /**
     * The mails the transport was handed, in order
     *
     * @var list<EmailMessageInterface>
     */
    private array $delivered = [];

    protected function setUp(): void
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);
        $this->objects = $objects;
    }

    #[Config('system/smtp/disable', '1', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAMailSentWhileSendingIsTurnedOffIsNotedAsHeldAndIsNotDelivered(): void
    {
        $mail = $this->mail();

        $this->transport($mail)->sendMessage();

        self::assertSame([], $this->delivered, 'The store held the mail back.');
        self::assertSame(
            [[DeliveryOutcome::Held, []]],
            array_map(
                static fn (DeliveryNoteInterface $note): array => [$note->getOutcome(), $note->getDeliveredTo()],
                $this->notesOf($mail)
            )
        );
        self::assertStringContainsString('Email sending is turned off', $this->notesOf($mail)[0]->getReason());
    }

    #[Config('system/smtp/disable', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAMailSentWhileSendingIsOnIsDeliveredWithoutANote(): void
    {
        $mail = $this->mail();

        $this->transport($mail)->sendMessage();

        self::assertSame([$mail], $this->delivered);
        self::assertSame([], $this->notesOf($mail));
    }

    /**
     * @param EmailMessageInterface $mail
     * @return list<DeliveryNoteInterface>
     */
    private function notesOf(EmailMessageInterface $mail): array
    {
        $notes = $this->objects->get(DeliveryNotesInterface::class);
        self::assertInstanceOf(DeliveryNotesInterface::class, $notes);

        return $notes->of($mail);
    }

    /**
     * A mail as Magento builds it
     *
     * @return EmailMessageInterface
     */
    private function mail(): EmailMessageInterface
    {
        $part = $this->service(MimePartInterfaceFactory::class)->create(['content' => '<p>Your order</p>']);
        $body = $this->service(MimeMessageInterfaceFactory::class)->create(['parts' => [$part]]);
        $addresses = $this->service(AddressFactory::class);

        return $this->service(EmailMessageInterfaceFactory::class)->create([
            'body' => $body,
            'to' => [$addresses->create(['email' => 'jane@example.com', 'name' => 'Jane'])],
            'from' => [$addresses->create(['email' => 'store@example.com', 'name' => 'Store'])],
            'subject' => 'Your order',
        ]);
    }

    /**
     * A mail transport with every plugin the store declares on the transport; it hands the mail to a callback instead
     * of a mail server
     *
     * The framework's test transport is asked for by name: the container's choice for the transport interface is the
     * store's real one.
     *
     * @param EmailMessageInterface $mail
     * @return TransportInterface
     */
    private function transport(EmailMessageInterface $mail): TransportInterface
    {
        $transport = $this->objects->create(TransportInterfaceMock::class, [
            'message' => $mail,
            'onMessageSentCallback' => function (EmailMessageInterface $sent): void {
                $this->delivered[] = $sent;
            },
        ]);
        self::assertInstanceOf(TransportInterface::class, $transport);

        return $transport;
    }

    /**
     * A service from the container, typed
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $service = $this->objects->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
