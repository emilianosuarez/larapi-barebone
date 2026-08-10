<?php

namespace Infrastructure\Api\Controllers;

use Infrastructure\Http\Controller as BaseController;
use Infrastructure\Version;
use OpenApi\Attributes as OA;

class DefaultApiController extends BaseController
{
    #[OA\Get(
        path: "/",
        tags: ["default"],
        summary: "API title and version",
        responses: [
            new OA\Response(
                response: 200,
                description: "OK",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "title", type: "string", example: "Larapi"),
                        new OA\Property(property: "version", type: "string"),
                    ],
                ),
            ),
        ],
    )]
    public function index()
    {
        return response()->json([
            'title'   => 'Larapi',
            'version' => Version::getGitTag()
        ]);
    }
}
