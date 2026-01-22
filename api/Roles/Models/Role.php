<?php

namespace Api\Roles\Models;

use Infrastructure\Database\Eloquent\Model;
use Spatie\Permission\Models\Role as RoleBase;

/**
 * @OA\Schema(
 *     schema="Role",
 *     required={"name"},
 *     @OA\Property(
 *          property="id",
 *          type="integer",
 *          description="ID",
 *    ),
 *     @OA\Property(
 *          property="name",
 *          type="string",
 *          description="Role's name",
 *          example="Administrator"
 *    ),
 * )
 */
class Role extends RoleBase
{
    const SUPER_ADMIN = 'super-admin';
    const ADMIN = 'admin';
    const USER = 'user';

    protected $fillable = [
        'name',
        'guard_name',
    ];

    protected $hidden = [
      'guard_name',
    ];
}
