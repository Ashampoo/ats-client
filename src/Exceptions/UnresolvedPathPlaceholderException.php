<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Exceptions;

use Ashampoo\AtsClient\Enums\AtsEndpoint;

class UnresolvedPathPlaceholderException extends AtsException
{
    public function __construct(string $placeholder, AtsEndpoint $endpoint)
    {
        parent::__construct(\sprintf(
            'Unresolved path placeholder "{%s}" while building URL for endpoint %s.',
            $placeholder,
            $endpoint->name,
        ));
    }
}
