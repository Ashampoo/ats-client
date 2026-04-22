<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Exceptions;

use Ashampoo\AtsClient\Enums\AtsEndpoint;

class MissingQueryParamException extends AtsException
{
    public function __construct(string $param, AtsEndpoint $endpoint)
    {
        parent::__construct(\sprintf('Required query parameter "%s" is missing for endpoint %s.', $param, $endpoint->name));
    }
}
