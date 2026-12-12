<?php

declare(strict_types=1);

namespace Omnider\Exception;

final class ApiException extends OmniderException
{
    /**
     * @param array<string, mixed>|string|null $body
     */
    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly array|string|null $body = null,
    ) {
        parent::__construct($message, $statusCode);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>|string|null
     */
    public function body(): array|string|null
    {
        return $this->body;
    }
}
