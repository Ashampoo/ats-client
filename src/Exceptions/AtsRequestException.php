<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Exceptions;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

class AtsRequestException extends AtsException
{
    public function __construct(private readonly RequestException $inner)
    {
        parent::__construct($inner->getMessage(), $inner->getCode(), $inner);
    }

    public function getResponse(): Response
    {
        return $this->inner->response;
    }
}
