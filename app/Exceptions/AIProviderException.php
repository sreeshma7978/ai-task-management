<?php

namespace App\Exceptions;

use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

class AIProviderException extends RuntimeException
{
    public static function fromThrowable(Throwable $exception): self
    {
        if ($exception instanceof RequestException && $exception->response) {
            $status = $exception->response->status();
            $providerMessage = data_get($exception->response->json(), 'error.message')
                ?? str($exception->response->body())->limit(240)->toString();

            return new self("OpenAI request failed ({$status}): {$providerMessage}", 0, $exception);
        }

        return new self('OpenAI request failed: '.$exception->getMessage(), 0, $exception);
    }
}
