<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\EmailTransport\Model;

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
use Hryvinskyi\EmailTransport\Api\MessageReaderInterface;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\EmailMessageInterface;
use Symfony\Component\Mime\Header\IdentificationHeader;
use Symfony\Component\Mime\Header\ParameterizedHeader;
use Symfony\Component\Mime\Part\AbstractMultipartPart;
use Symfony\Component\Mime\Part\AbstractPart;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\TextPart;

/**
 * Reads a mail Magento built from the Symfony message it holds
 *
 * The parts are walked depth-first. A file part (a data part, which is a text part to Symfony) is an attachment and
 * never the body; a text part marked as an attachment is never the body either. Each attachment keeps its decoded
 * bytes, its disposition (one outside the known ones is read as an attachment, so an odd value never makes a mail
 * unreadable) and the id the body refers to it by. That id is read only when the mail gave one: asking a data part for
 * an id it was never given makes it invent and keep a random one, so the part is asked only when it has one, and
 * otherwise the Content-ID header a related part writes is read.
 *
 * A part whose text or bytes come from a stream that cannot be rewound (a pipe, a remote file) is never read: Symfony
 * reads such a stream to its end and cannot go back, so the transport would then send the part empty. Such a file is
 * read without its bytes, and such a body is not read at all. Symfony decides when it is given the stream whether it
 * can rewind it, and keeps that answer in a property of its own, which is read through a closure bound to the part.
 */
class SymfonyMessageReader implements MessageReaderInterface
{
    private const string SUBTYPE_HTML = 'html';
    private const string SUBTYPE_PLAIN = 'plain';
    private const string DISPOSITION_ATTACHMENT = 'attachment';
    private const string HEADER_CONTENT_ID = 'Content-ID';
    private const string HEADER_CONTENT_TYPE = 'Content-Type';
    private const string PARAMETER_NAME = 'name';
    private const string UNNAMED_FILE = 'attachment';

    /**
     * @param MailAddressInterfaceFactory $addressFactory
     * @param MailBodyInterfaceFactory $bodyFactory
     * @param MailAttachmentInterfaceFactory $attachmentFactory
     * @param MailSnapshotInterfaceFactory $snapshotFactory
     */
    public function __construct(
        private readonly MailAddressInterfaceFactory $addressFactory,
        private readonly MailBodyInterfaceFactory $bodyFactory,
        private readonly MailAttachmentInterfaceFactory $attachmentFactory,
        private readonly MailSnapshotInterfaceFactory $snapshotFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(EmailMessageInterface $message): MailSnapshotInterface
    {
        $root = $message instanceof EmailMessage ? $message->getSymfonyMessage()->getBody() : null;
        $parts = $root === null ? [] : iterator_to_array($this->leaves($root), false);
        $subject = $message->getSubject();

        return $this->snapshotFactory->create([
            'from' => $this->addresses($message->getFrom()),
            'to' => $this->addresses($message->getTo()),
            'cc' => $this->addresses($message->getCc()),
            'bcc' => $this->addresses($message->getBcc()),
            'replyTo' => $this->addresses($message->getReplyTo()),
            'subject' => is_scalar($subject) ? (string) $subject : '',
            'attachments' => $this->attachments($parts),
            'body' => $this->body($parts),
        ]);
    }

    /**
     * The addresses of one header; an entry without an address names nobody
     *
     * @param array<mixed>|null $entries
     * @return list<MailAddressInterface>
     */
    private function addresses(?array $entries): array
    {
        $addresses = [];
        foreach ($entries ?? [] as $entry) {
            if (!$entry instanceof Address) {
                continue;
            }
            $email = trim((string) $entry->getEmail());
            if ($email === '') {
                continue;
            }
            $addresses[] = $this->addressFactory->create(['email' => $email, 'name' => $entry->getName()]);
        }

        return $addresses;
    }

    /**
     * The parts that hold content, depth-first
     *
     * @param AbstractPart $part
     * @return \Generator<int, AbstractPart>
     */
    private function leaves(AbstractPart $part): \Generator
    {
        if (!$part instanceof AbstractMultipartPart) {
            yield $part;

            return;
        }

        foreach ($part->getParts() as $child) {
            yield from $this->leaves($child);
        }
    }

    /**
     * The first HTML text of the mail, else its first plain text
     *
     * @param list<AbstractPart> $parts
     * @return MailBodyInterface|null
     */
    private function body(array $parts): ?MailBodyInterface
    {
        $plain = null;
        foreach ($parts as $part) {
            if (!$this->isText($part)) {
                continue;
            }
            if ($part->getMediaSubtype() === self::SUBTYPE_HTML) {
                return $this->bodyOf($part, BodyType::Html);
            }
            if ($plain === null && $part->getMediaSubtype() === self::SUBTYPE_PLAIN) {
                $plain = $part;
            }
        }

        return $plain === null ? null : $this->bodyOf($plain, BodyType::Plain);
    }

    /**
     * The text of the part as the mail's body, or null when reading it would take it from the mail
     *
     * @param TextPart $part
     * @param BodyType $type
     * @return MailBodyInterface|null
     */
    private function bodyOf(TextPart $part, BodyType $type): ?MailBodyInterface
    {
        $content = $this->readable($part);

        return $content === null ? null : $this->bodyFactory->create(['content' => $content, 'type' => $type]);
    }

    /**
     * The decoded text or bytes of the part, or null when they come from a stream that cannot be rewound
     *
     * Symfony's answer is true for a stream it can rewind, false for one it cannot, and null for a body that is no
     * stream.
     *
     * @param TextPart $part
     * @return string|null
     */
    private function readable(TextPart $part): ?string
    {
        $rewindable = \Closure::bind(fn (): mixed => $this->seekable, $part, TextPart::class)();

        return $rewindable === false ? null : $part->getBody();
    }

    /**
     * Whether the part is text the reader of the mail sees: a text part that is no file and is not attached
     *
     * @param AbstractPart $part
     * @return bool
     * @phpstan-assert-if-true TextPart $part
     */
    private function isText(AbstractPart $part): bool
    {
        return $part instanceof TextPart
            && !$part instanceof DataPart
            && $part->getDisposition() !== self::DISPOSITION_ATTACHMENT;
    }

    /**
     * Every file part of the mail, in order
     *
     * @param list<AbstractPart> $parts
     * @return list<MailAttachmentInterface>
     */
    private function attachments(array $parts): array
    {
        $attachments = [];
        foreach ($parts as $part) {
            if (!$part instanceof DataPart) {
                continue;
            }
            $attachments[] = $this->attachmentFactory->create([
                'fileName' => $this->fileName($part),
                'contentType' => $part->getContentType(),
                'disposition' => AttachmentDisposition::tryFrom((string) $part->getDisposition())
                    ?? AttachmentDisposition::Attachment,
                'content' => $this->readable($part),
                'contentId' => $this->contentId($part),
            ]);
        }

        return $attachments;
    }

    /**
     * The file name of the part, else the name its content type gives, else a neutral one
     *
     * @param DataPart $part
     * @return string
     */
    private function fileName(DataPart $part): string
    {
        $fileName = $part->getFilename();
        if ($fileName !== null && $fileName !== '') {
            return $fileName;
        }

        $contentType = $part->getPreparedHeaders()->get(self::HEADER_CONTENT_TYPE);
        $name = $contentType instanceof ParameterizedHeader
            ? $contentType->getParameter(self::PARAMETER_NAME)
            : null;

        return $name === null || $name === '' ? self::UNNAMED_FILE : $name;
    }

    /**
     * The id the mail gave the part, read without making the part invent one
     *
     * @param DataPart $part
     * @return string|null
     */
    private function contentId(DataPart $part): ?string
    {
        if ($part->hasContentId()) {
            return $part->getContentId();
        }

        $header = $part->getHeaders()->get(self::HEADER_CONTENT_ID);

        return $header instanceof IdentificationHeader ? $header->getId() : null;
    }
}
