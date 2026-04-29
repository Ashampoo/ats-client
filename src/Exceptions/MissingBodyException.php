<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Exceptions;

use Ashampoo\AtsClient\Enums\AtsEndpoint;

class MissingBodyException extends AtsException
{
    public function __construct(AtsEndpoint $endpoint)
    {
        parent::__construct(\sprintf('Request body is required for endpoint %s but was not provided.', $endpoint->name));
    }
}
