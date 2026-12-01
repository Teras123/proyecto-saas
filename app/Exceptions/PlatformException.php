<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Client\Response;

class PlatformException extends Exception
{
    protected ?Response $response = null;

    public function __construct(string $message, ?Response $response = null)
    {
        parent::__construct($message);
        $this->response = $response;
    }

    public function context(): array
    {
        if (! $this->response) {
            return [];
        }

        return [
            'status' => $this->response->status(),
            'body' => $this->response->body(),
            'headers' => $this->response->headers(),
        ];
    }
}
