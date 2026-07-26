<?php

namespace Api\Permissions\Models;

use Database\Factories\PermissionFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Infrastructure\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission as PermissionBase;

/**
 *  @OA\Schema(
 *      schema="Permission",
 *      required={"name", "guard_name"},
 *      @OA\Property(
 *          property="id",
 *          type="integer",
 *          description="ID",
 *      ),
 *     @OA\Property(
 *          property="name",
 *          type="string",
 *          description="Permission's name",
 *          example="users.getAll"
 *    ),
 *     @OA\Property(
 *          property="guard_name",
 *          type="string",
 *          description="permission guard's name",
 *          example="api"
 *    ),
 *  )
 */
class Permission extends PermissionBase
{
    use HasFactory;

    protected static function newFactory(): Factory
    {
        return PermissionFactory::new();
    }

    protected $fillable = [
        'name',
        'guard_name',
    ];
}
