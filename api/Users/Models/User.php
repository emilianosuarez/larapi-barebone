<?php

namespace Api\Users\Models;

use Infrastructure\Auth\User as Authenticatable;

/**
 * @OA\Schema(
 *     schema="User",
 *     required={"name", "email", "password"},
 *     @OA\Property(
 *          property="id",
 *          type="integer",
 *          description="ID",
 *     ),
 *     @OA\Property(
 *          property="name",
 *          type="string",
 *          description="User's name",
 *          example="John"
 *     ),
 *     @OA\Property(
 *          property="email",
 *          type="string",
 *          description="User's email",
 *          example="john@mail.com"
 *     ),
 *     @OA\Property(
 *          property="password",
 *          type="string",
 *          description="Password",
 *          example="12345678",
 *    ),
 *    @OA\Property(
 *          property="active",
 *          type="boolean",
 *          description="Indicates is the user is active or not",
 *          example=true,
 *    ),
 * ),
 *
 * @OA\Schema(
 *    schema="UserUpdate",
 *    required={},
 *    @OA\Property(
 *          property="name",
 *          type="string",
 *          description="User's name",
 *          example="John"
 *    ),
 * ),
*/
class User extends Authenticatable {}
