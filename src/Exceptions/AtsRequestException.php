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

    /**
     * The HTTP response that triggered the error.
     *
     * Always set: Laravel's RequestException is only thrown once a response
     * is available. Network-level failures surface as ConnectionException
     * instead and are not wrapped here.
     */
    public function getResponse(): Response
    {
        return $this->inner->response;
    }
}
