<?php
namespace Modules\User\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Role as SpatieRole;
use Modules\Support\Concerns\HasUuid;

class Role extends SpatieRole
{
    use HasFactory;
    use HasUuid;

    protected $fillable = ['uuid', 'name', 'guard_name'];

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';
}