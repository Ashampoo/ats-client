<?php

namespace Ashampoo\AtsClient\Facades;

use Ashampoo\AtsClient\AtsClient;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Http\Client\Response send(\Ashampoo\AtsClient\Enums\AtsEndpoint $endpoint, array $params = [], array $data = [])
 * @method static \Illuminate\Http\Client\Response upload(\Ashampoo\AtsClient\Enums\AtsEndpoint $endpoint, string $filePath, string $fieldName = 'file', array $params = [], array $data = [])
 *
 * @see \Ashampoo\AtsClient\AtsClient
 */
class Ats extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AtsClient::class;
    }
}
