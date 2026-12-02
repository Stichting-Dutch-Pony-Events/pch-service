<?php

namespace App\Util\Exceptions\Response;

use App\Util\Exceptions\Exception\Parameter;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

#[OA\Schema(description: 'Error returned for exceptions that are safe to show to the client')]
class PublicExceptionResponse
{
    /**
     * @param string $message
     * @param Parameter[] $parameters
     */
    public function __construct(
        #[OA\Property(description: 'Human readable error message', example: 'Attendee not found')]
        public string $message,
        #[OA\Property(description: 'Additional details about the error', type: 'array', items: new OA\Items(ref: new Model(type: Parameter::class)))]
        public array  $parameters
    ) {
    }
}
