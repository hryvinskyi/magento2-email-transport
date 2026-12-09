<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Api\Data;

/**
 * A file a mail carries, as a file of its own or shown inside its body
 *
 * Its bytes are unknown when reading them would take them from the mail: a file whose bytes come from a stream that
 * cannot be rewound (a pipe, a remote file) can be read once, and that once belongs to the transport that sends it.
 * Such a file is known by its name, type and disposition alone.
 *
 * @api
 */
interface MailAttachmentInterface
{
    /**
     * The name the file is sent under; "attachment" when the mail gives it none
     *
     * @return string
     */
    public function getFileName(): string;

    /**
     * The media type of the file, such as "application/pdf"
     *
     * @return string
     */
    public function getContentType(): string;

    /**
     * Whether the file is attached on its own or shown inside the body
     *
     * @return AttachmentDisposition
     */
    public function getDisposition(): AttachmentDisposition;

    /**
     * The id the body refers to the file by, or null when the mail gave it none
     *
     * @return string|null
     */
    public function getContentId(): ?string;

    /**
     * The size of the decoded file, in bytes
     *
     * @return int|null Null exactly when its bytes are unknown
     */
    public function getSize(): ?int;

    /**
     * The decoded bytes of the file
     *
     * @return string|null Null when they could not be read without taking them from the mail
     */
    public function getContent(): ?string;
}
