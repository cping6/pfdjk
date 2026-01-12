<?php

declare(strict_types=1);

namespace Cping\Pfdjk;

use Exception;

class ApiException extends Exception
{
    private array $response;

    public function __construct(string $message, array $response = [], int $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->response = $response;
    }

    public function getResponse(): array
    {
        return $this->response;
    }
}
