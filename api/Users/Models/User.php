<?php

namespace Api\Users\Models;

use Infrastructure\Auth\User as Authenticatable;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "User",
    required: ["name", "email", "password"],
    properties: [
        new OA\Property(property: "id", type: "integer", description: "ID"),
        new OA\Property(property: "name", type: "string", description: "User's name", example: "John"),
        new OA\Property(property: "email", type: "string", description: "User's email", example: "john@mail.com"),
        new OA\Property(property: "password", type: "string", description: "Password", example: "12345678"),
        new OA\Property(property: "active", type: "boolean", description: "Indicates is the user is active or not", example: true),
    ],
)]
#[OA\Schema(
    schema: "UserUpdate",
    properties: [
        new OA\Property(property: "name", type: "string", description: "User's name", example: "John"),
    ],
)]
class User extends Authenticatable {}
