<?php

namespace Infrastructure\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(title: "Larapi Barebone API", version: "1.0.0")]
#[OA\Server(url: "/api")]
#[OA\SecurityScheme(
    securityScheme: "oauth2_security",
    type: "oauth2",
    flows: [
        new OA\Flow(
            flow: "password",
            tokenUrl: "/api/login",
            refreshUrl: "/api/login/refresh",
            scopes: [],
        ),
    ],
)]
#[OA\Schema(
    schema: "PermissionIdArray",
    description: "Array of Permission IDs",
    type: "array",
    items: new OA\Items(type: "integer"),
)]
#[OA\Schema(
    schema: "RoleIdArray",
    description: "Array of Role IDs",
    type: "array",
    items: new OA\Items(type: "integer"),
)]
class OpenApiInfo
{
}
