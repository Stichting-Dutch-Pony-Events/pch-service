<?php

namespace App\Util\ApiDoc;

use Nelmio\ApiDocBundle\Describer\DescriberInterface;
use OpenApi\Annotations as OA;
use OpenApi\Generator;

/**
 * Adds the shared 401/403 responses to every operation that requires authentication.
 */
class AuthErrorResponsesDescriber implements DescriberInterface
{
    private const array RESPONSES = [
        '401' => '#/components/responses/Unauthorized',
        '403' => '#/components/responses/Forbidden',
    ];

    public function describe(OA\OpenApi $api): void
    {
        if (Generator::isDefault($api->paths)) {
            return;
        }

        foreach ($api->paths as $path) {
            foreach (['get', 'put', 'post', 'delete', 'patch'] as $method) {
                $operation = $path->{$method};

                // An explicit empty security list marks a public operation
                if (Generator::isDefault($operation) || $operation->security === []) {
                    continue;
                }

                $existing = Generator::isDefault($operation->responses) ? [] : $operation->responses;
                $codes = array_map(static fn(OA\Response $r) => (string)$r->response, $existing);

                foreach (self::RESPONSES as $code => $ref) {
                    // PHP turns the numeric string keys into ints
                    $code = (string)$code;

                    if (!in_array($code, $codes, true)) {
                        $existing[] = new OA\Response(['response' => $code, 'ref' => $ref, '_context' => $operation->_context]);
                    }
                }

                $operation->responses = $existing;
            }
        }
    }
}
