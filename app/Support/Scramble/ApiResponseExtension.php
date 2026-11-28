<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Response as OpenApiResponse;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\MixedType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;

class ApiResponseExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo)
    {
        $schema = new ObjectType();

        $schema->addProperty('success', new BooleanType());
        $schema->addProperty('message', new StringType());
        $schema->addProperty('data', new MixedType());
        $schema->addProperty('meta', new MixedType());
        $schema->addProperty('errors', new MixedType());

        $schema->setRequired([
            'success',
            'message',
            'data',
            'meta',
            'errors',
        ]);

        foreach ($operation->responses ?? [] as $response) {
            if (! $response instanceof OpenApiResponse) {
                continue;
            }

            if (! isset($response->content['application/json'])) {
                continue;
            }

            $response->setContent(
                'application/json',
                Schema::fromType($schema)
            );
        }
    }
}