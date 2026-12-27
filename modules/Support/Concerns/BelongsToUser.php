<?php

namespace Modules\Support\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Models\User;

trait BelongsToUser
{
    protected function belongsToUser(string $foreignKey): BelongsTo
    {
        return $this->belongsTo(User::class, $foreignKey, 'id');
    }
}