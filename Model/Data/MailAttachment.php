<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Model\Data;

use Hryvinskyi\EmailTransport\Api\Data\AttachmentDisposition;
use Hryvinskyi\EmailTransport\Api\Data\MailAttachmentInterface;

/**
 * A file a mail carries, with its decoded bytes; created through its generated factory with the arguments "fileName",
 * "contentType", "disposition", "content" and "contentId"
 *
 * Its size is the length of the bytes it holds, so the two can never disagree; without bytes it has no size.
 */
class MailAttachment implements MailAttachmentInterface
{
    /**
     * @param string $fileName
     * @param string $contentType
     * @param AttachmentDisposition $disposition
     * @param string|null $content Null when the bytes are unknown
     * @param string|null $contentId
     */
    public function __construct(
        private readonly string $fileName,
        private readonly string $contentType,
        private readonly AttachmentDisposition $disposition,
        private readonly ?string $content,
        private readonly ?string $contentId = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getFileName(): string
    {
        return $this->fileName;
    }

    /**
     * @inheritDoc
     */
    public function getContentType(): string
    {
        return $this->contentType;
    }

    /**
     * @inheritDoc
     */
    public function getDisposition(): AttachmentDisposition
    {
        return $this->disposition;
    }

    /**
     * @inheritDoc
     */
    public function getContentId(): ?string
    {
        return $this->contentId;
    }

    /**
     * @inheritDoc
     */
    public function getSize(): ?int
    {
        return $this->content === null ? null : strlen($this->content);
    }

    /**
     * @inheritDoc
     */
    public function getContent(): ?string
    {
        return $this->content;
    }
}
