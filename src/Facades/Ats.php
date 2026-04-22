<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Facades;

use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Http\Client\Response send(\Ashampoo\AtsClient\Enums\AtsEndpoint $endpoint, array<string, scalar> $path = [], array<string, mixed> $query = [], array<string, mixed> $body = [])
 * @method static \Illuminate\Http\Client\Response upload(\Ashampoo\AtsClient\Enums\AtsEndpoint $endpoint, string $filePath, string $fieldName = 'file', array<string, scalar> $path = [], array<string, mixed> $query = [], array<string, mixed> $formFields = [])
 *
 * @see \Ashampoo\AtsClient\AtsClient
 */
class Ats extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AtsClientInterface::class;
    }
}
