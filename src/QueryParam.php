<?php

namespace Ashampoo\AtsClient;

class QueryParam
{
    public function __construct(
        public readonly string $name,
        public readonly bool $required = false,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
