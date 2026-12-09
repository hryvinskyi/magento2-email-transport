<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);


namespace Hryvinskyi\EmailTransport\Model\Data;

use Hryvinskyi\EmailTransport\Api\Data\MailAddressInterface;

/**
 * An address of a mail, kept in the one spelling it is compared by; created through its generated factory with the
 * arguments "email" and "name"
 */
class MailAddress implements MailAddressInterface
{
    /**
     * @var string
     */
    private readonly string $email;

    /**
     * @var string|null
     */
    private readonly ?string $name;

    /**
     * @param string $email
     * @param string|null $name
     * @throws \InvalidArgumentException When the address is empty
     */
    public function __construct(string $email, ?string $name = null)
    {
        $email = mb_strtolower(trim($email));
        if ($email === '') {
            throw new \InvalidArgumentException('An email address cannot be empty.');
        }

        $name = $name === null ? '' : trim($name);
        $this->email = $email;
        $this->name = $name === '' ? null : $name;
    }

    /**
     * @inheritDoc
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @inheritDoc
     */
    public function getName(): ?string
    {
        return $this->name;
    }
}
