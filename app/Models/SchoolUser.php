<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class SchoolUser extends User
{
    protected $table = 'users';

    public function getMorphClass(): string
    {
        return User::class;
    }

    protected static function booted(): void
    {
        static::addGlobalScope('school-account', static function (Builder $query): void {
            $query->whereIn('role', ['teacher', 'student', 'guardian']);
        });
    }
}
