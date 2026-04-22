<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient;

final readonly class QueryParam
{
    public function __construct(
        public string $name,
        public bool $required = false,
    ) {}
}
