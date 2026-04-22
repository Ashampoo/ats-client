<?php

namespace Ashampoo\AtsClient\Exceptions;

use Ashampoo\AtsClient\Enums\AtsEndpoint;

class MissingQueryParamException extends \InvalidArgumentException
{
    public function __construct(string $param, AtsEndpoint $endpoint)
    {
        parent::__construct("Required query parameter \"{$param}\" is missing for endpoint {$endpoint->name}.");
    }
}
