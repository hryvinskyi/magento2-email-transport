<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Test\Unit\Model;

use Hryvinskyi\EmailTransport\Api\Data\AttachmentDisposition;
use Hryvinskyi\EmailTransport\Api\Data\BodyType;
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\Data\MailAttachmentInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailAttachmentInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\Data\MailBodyInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailBodyInterfaceFactory;
use Hryvinskyi\EmailTransport\Api\Data\MailSnapshotInterface;
use Hryvinskyi\EmailTransport\Api\Data\MailSnapshotInterfaceFactory;
use Hryvinskyi\EmailTransport\Model\Data\MailAddress;
use Hryvinskyi\EmailTransport\Model\Data\MailAttachment;
use Hryvinskyi\EmailTransport\Model\Data\MailBody;
use Hryvinskyi\EmailTransport\Model\Data\MailSnapshot;
use Hryvinskyi\EmailTransport\Model\SymfonyMessageReader;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\AddressFactory;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MimeMessageInterface;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\Part\AbstractPart;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\AlternativePart;
use Symfony\Component\Mime\Part\Multipart\MixedPart;
use Symfony\Component\Mime\Part\Multipart\RelatedPart;
use Symfony\Component\Mime\Part\TextPart;

/**
 * A mail is read as its reader sees it: the HTML body when there is one, else the plain-text one, decoded and never a
 * file attached to it; every file part as an attachment with its decoded bytes; and its addresses by header
 */
class SymfonyMessageReaderTest extends TestCase
{
    private const HTML = '<p style="color:#333">Grüße — your order of 100% wool socks has been shipped and is on its'
        . ' way to you now; thank you for shopping with us.</p>';
    private const PLAIN = 'Your order has been shipped.';
    private const PDF = "%PDF-1.4\n\x00\x01\x02 invoice";
    private const PNG = "\x89PNG\r\n\x1a\n logo";

    public function testAnHtmlBodySentQuotedPrintableIsReadDecodedAsHtml(): void
    {
        $body = new TextPart(self::HTML, 'utf-8', 'html', 'quoted-printable');
        self::assertNotSame(self::HTML, $body->bodyToString(), 'The body goes out encoded.');

        self::assertSame([self::HTML, BodyType::Html], $this->bodyOf($this->read($body)));
    }

    public function testTheHtmlAlternativeIsReadOverThePlainTextOneBeforeIt(): void
    {
        $snapshot = $this->read(new AlternativePart(
            new TextPart(self::PLAIN, 'utf-8', 'plain', 'quoted-printable'),
            new TextPart(self::HTML, 'utf-8', 'html', 'quoted-printable')
        ));

        self::assertSame([self::HTML, BodyType::Html], $this->bodyOf($snapshot));
    }

    public function testAPlainTextBodyIsReadAsPlainText(): void
    {
        $snapshot = $this->read(new TextPart(self::PLAIN, 'utf-8', 'plain', 'quoted-printable'));

        self::assertSame([self::PLAIN, BodyType::Plain], $this->bodyOf($snapshot));
    }

    public function testTheHtmlInsideAnAlternativeIsFoundPastTheAttachmentsOfAMixedMessage(): void
    {
        $snapshot = $this->read(new MixedPart(
            new DataPart(self::PDF, 'invoice.pdf', 'application/pdf'),
            new AlternativePart(
                new TextPart(self::PLAIN, 'utf-8', 'plain'),
                new TextPart(self::HTML, 'utf-8', 'html')
            )
        ));

        self::assertSame([self::HTML, BodyType::Html], $this->bodyOf($snapshot));
    }

    public function testAnAttachedHtmlFileIsNotTakenForTheBody(): void
    {
        $snapshot = $this->read(new MixedPart(
            new TextPart(self::PLAIN, 'utf-8', 'plain'),
            new DataPart('<html><body>Terms</body></html>', 'terms.html', 'text/html')
        ));

        self::assertSame([self::PLAIN, BodyType::Plain], $this->bodyOf($snapshot));
    }

    public function testAnHtmlTextPartMarkedAsAnAttachmentIsNotTakenForTheBody(): void
    {
        $attached = new TextPart('<html><body>Terms</body></html>', 'utf-8', 'html');
        $attached->setDisposition('attachment');

        $snapshot = $this->read(new MixedPart(new TextPart(self::PLAIN, 'utf-8', 'plain'), $attached));

        self::assertSame([self::PLAIN, BodyType::Plain], $this->bodyOf($snapshot));
    }

    public function testAMessageThatIsOnlyAnAttachmentHasNoBody(): void
    {
        self::assertNull($this->read(new DataPart(self::PDF, 'invoice.pdf', 'application/pdf'))->getBody());
    }

    public function testAnAttachedFileIsReadWithItsNameTypeAndDecodedBytesAndNoContentId(): void
    {
        $snapshot = $this->read(new MixedPart(
            new TextPart(self::HTML, 'utf-8', 'html'),
            new DataPart(self::PDF, 'invoice-1001.pdf', 'application/pdf')
        ));

        self::assertSame(
            [[
                'invoice-1001.pdf',
                'application/pdf',
                AttachmentDisposition::Attachment,
                null,
                strlen(self::PDF),
                self::PDF,
            ]],
            $this->attachmentsOf($snapshot)
        );
    }

    public function testAnInlineImageKeepsTheContentIdItWasGiven(): void
    {
        $image = (new DataPart(self::PNG, 'logo.png', 'image/png'))->asInline()->setContentId('logo@store.example');

        $snapshot = $this->read(new MixedPart(new TextPart(self::HTML, 'utf-8', 'html'), $image));

        self::assertSame(
            [[
                'logo.png',
                'image/png',
                AttachmentDisposition::Inline,
                'logo@store.example',
                strlen(self::PNG),
                self::PNG,
            ]],
            $this->attachmentsOf($snapshot)
        );
    }

    public function testAnInlineImageOfARelatedPartIsReadWithTheContentIdThePartWroteIntoItsHeader(): void
    {
        $image = (new DataPart(self::PNG, 'logo.png', 'image/png'))->asInline();
        $related = new RelatedPart(new TextPart(self::HTML, 'utf-8', 'html'), $image);
        $header = $image->getHeaders()->get('Content-ID');
        self::assertInstanceOf(\Symfony\Component\Mime\Header\IdentificationHeader::class, $header);
        $written = $header->getId();
        self::assertNotNull($written);

        $attachments = $this->attachmentsOf($this->read($related));

        self::assertCount(1, $attachments);
        self::assertSame(['logo.png', AttachmentDisposition::Inline, $written], [
            $attachments[0][0],
            $attachments[0][2],
            $attachments[0][3],
        ]);
    }

    public function testAPartWithADispositionOutsideTheKnownOnesIsReadAsAnAttachment(): void
    {
        $part = (new DataPart(self::PDF, 'form.pdf', 'application/pdf'))->setDisposition('form-data');

        $attachments = $this->attachmentsOf($this->read(new MixedPart(new TextPart(self::PLAIN), $part)));

        self::assertCount(1, $attachments);
        self::assertSame(['form.pdf', AttachmentDisposition::Attachment], [$attachments[0][0], $attachments[0][2]]);
    }

    public function testAFileWithoutAFileNameIsNamedByTheNameOfItsContentType(): void
    {
        $part = (new DataPart(self::PDF, null, 'application/pdf'))->setName('statement.pdf');

        $attachments = $this->attachmentsOf($this->read(new MixedPart(new TextPart(self::PLAIN), $part)));

        self::assertCount(1, $attachments);
        self::assertSame('statement.pdf', $attachments[0][0]);
    }

    public function testAFileWithNoNameAtAllIsNamedAttachment(): void
    {
        $part = new DataPart(self::PDF, null, 'application/pdf');

        $attachments = $this->attachmentsOf($this->read(new MixedPart(new TextPart(self::PLAIN), $part)));

        self::assertCount(1, $attachments);
        self::assertSame('attachment', $attachments[0][0]);
    }

    public function testAFileOverAStreamThatCannotBeRewoundIsReadWithoutItsBytesAndLeftForTheTransport(): void
    {
        $file = new DataPart($this->unrewindable(self::PDF), 'invoice.pdf', 'application/pdf');

        $snapshot = $this->read(new MixedPart(new TextPart(self::HTML, 'utf-8', 'html'), $file));

        self::assertSame(
            [['invoice.pdf', 'application/pdf', AttachmentDisposition::Attachment, null, null, null]],
            $this->attachmentsOf($snapshot)
        );
        self::assertSame(self::PDF, $file->getBody(), 'Every byte of the file is still there to be sent.');
    }

    public function testABodyOverAStreamThatCannotBeRewoundIsNotReadAndIsLeftForTheTransport(): void
    {
        $body = new TextPart($this->unrewindable(self::HTML), 'utf-8', 'html');

        $snapshot = $this->read($body);

        self::assertNull($snapshot->getBody());
        self::assertSame(self::HTML, $body->getBody(), 'Every byte of the body is still there to be sent.');
    }

    public function testAMessageOfAnotherImplementationHasItsAddressesAndSubjectAndNoBodyOrAttachments(): void
    {
        $message = $this->createMock(EmailMessageInterface::class);
        $message->method('getTo')->willReturn([new Address('jane@example.com', 'Jane')]);
        $message->method('getSubject')->willReturn('Your order');

        $snapshot = $this->reader()->read($message);

        self::assertSame([['jane@example.com', 'Jane']], $this->addressesOf($snapshot->getTo()));
        self::assertSame('Your order', $snapshot->getSubject());
        self::assertNull($snapshot->getBody());
        self::assertSame([], $snapshot->getAttachments());
    }

    public function testAHeaderEntryWithNoAddressIsLeftOutAndTheOthersAreKept(): void
    {
        $message = $this->createMock(EmailMessageInterface::class);
        $message->method('getTo')->willReturn([new Address(null, 'Nobody'), new Address('jane@example.com', 'Jane')]);

        $snapshot = $this->reader()->read($message);

        self::assertSame([['jane@example.com', 'Jane']], $this->addressesOf($snapshot->getTo()));
    }

    /**
     * The snapshot of a mail with the given body, as Magento builds it
     *
     * @param AbstractPart $body
     * @return MailSnapshotInterface
     */
    private function read(AbstractPart $body): MailSnapshotInterface
    {
        $message = new EmailMessage(
            $this->body(new Message(null, $body)),
            [new Address('jane@example.com', 'Jane')],
            $this->createMock(MimeMessageInterfaceFactory::class),
            $this->addressFactory(),
            logger: new NullLogger()
        );

        return $this->reader()->read($message);
    }

    /**
     * @param MailSnapshotInterface $snapshot
     * @return array{string, BodyType}|null
     */
    private function bodyOf(MailSnapshotInterface $snapshot): ?array
    {
        $body = $snapshot->getBody();

        return $body === null ? null : [$body->getContent(), $body->getType()];
    }

    /**
     * Each attachment as file name, content type, disposition, content id, size and content
     *
     * @param MailSnapshotInterface $snapshot
     * @return list<array{string, string, AttachmentDisposition, string|null, int|null, string|null}>
     */
    private function attachmentsOf(MailSnapshotInterface $snapshot): array
    {
        return array_map(
            static fn (MailAttachmentInterface $attachment): array => [
                $attachment->getFileName(),
                $attachment->getContentType(),
                $attachment->getDisposition(),
                $attachment->getContentId(),
                $attachment->getSize(),
                $attachment->getContent(),
            ],
            $snapshot->getAttachments()
        );
    }

    /**
     * @param list<MailAddressInterface> $addresses
     * @return list<array{string, string|null}>
     */
    private function addressesOf(array $addresses): array
    {
        return array_map(
            static fn (MailAddressInterface $address): array => [$address->getEmail(), $address->getName()],
            $addresses
        );
    }

    /**
     * A stream holding the bytes that, like a pipe or a remote file, can be read once and never rewound
     *
     * @param string $bytes
     * @return resource
     */
    private function unrewindable(string $bytes)
    {
        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        self::assertIsArray($pair);
        [$reading, $writing] = $pair;
        fwrite($writing, $bytes);
        fclose($writing);
        self::assertFalse(stream_get_meta_data($reading)['seekable']);

        return $reading;
    }

    /**
     * @return SymfonyMessageReader
     */
    private function reader(): SymfonyMessageReader
    {
        $addresses = $this->createMock(MailAddressInterfaceFactory::class);
        $addresses->method('create')->willReturnCallback(
            static fn (array $data): MailAddressInterface => (new \ReflectionClass(MailAddress::class))
                ->newInstanceArgs($data)
        );
        $bodies = $this->createMock(MailBodyInterfaceFactory::class);
        $bodies->method('create')->willReturnCallback(
            static fn (array $data): MailBodyInterface => (new \ReflectionClass(MailBody::class))
                ->newInstanceArgs($data)
        );
        $attachments = $this->createMock(MailAttachmentInterfaceFactory::class);
        $attachments->method('create')->willReturnCallback(
            static fn (array $data): MailAttachmentInterface => (new \ReflectionClass(MailAttachment::class))
                ->newInstanceArgs($data)
        );
        $snapshots = $this->createMock(MailSnapshotInterfaceFactory::class);
        $snapshots->method('create')->willReturnCallback(
            static fn (array $data): MailSnapshotInterface => (new \ReflectionClass(MailSnapshot::class))
                ->newInstanceArgs($data)
        );

        return new SymfonyMessageReader($addresses, $bodies, $attachments, $snapshots);
    }

    /**
     * Magento's address factory, building the address it is asked for
     *
     * @return AddressFactory
     */
    private function addressFactory(): AddressFactory
    {
        $factory = $this->createMock(AddressFactory::class);
        $factory->method('create')->willReturnCallback(
            static function (array $data): Address {
                $email = $data['email'] ?? null;
                $name = $data['name'] ?? null;

                return new Address(is_string($email) ? $email : null, is_string($name) ? $name : null);
            }
        );

        return $factory;
    }

    /**
     * A mail body that hands the mail the Symfony message it was built from, as Magento's own body does
     *
     * @param Message $message
     * @return MimeMessageInterface
     */
    private function body(Message $message): MimeMessageInterface
    {
        return new class ($message) implements MimeMessageInterface {
            /**
             * @param Message $message
             */
            public function __construct(private readonly Message $message)
            {
            }

            /**
             * @return Message
             */
            public function getMimeMessage(): Message
            {
                return $this->message;
            }

            /**
             * @return array<int, mixed>
             */
            public function getParts(): array
            {
                return [];
            }

            /**
             * @return bool
             */
            public function isMultiPart(): bool
            {
                return false;
            }

            /**
             * @param string $endOfLine
             * @return string
             */
            public function getMessage(string $endOfLine = "\n"): string
            {
                return '';
            }

            /**
             * @param int $partNum
             * @return array<int|string, mixed>
             */
            public function getPartHeadersAsArray(int $partNum): array
            {
                return [];
            }

            /**
             * @param int $partNum
             * @param string $endOfLine
             * @return string
             */
            public function getPartHeaders(int $partNum, string $endOfLine = "\n"): string
            {
                return '';
            }

            /**
             * @param int $partNum
             * @param string $endOfLine
             * @return string
             */
            public function getPartContent(int $partNum, string $endOfLine = "\n"): string
            {
                return '';
            }
        };
    }
}
