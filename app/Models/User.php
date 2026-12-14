<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'username', 'first_name', 'last_name', 'email', 'password', 'gender', 'country',
    'address', 'status', 'department_id', 'position_id', 'last_accessed_at',
])]
#[Hidden(['password', 'remember_token'])]
#[Appends(['name'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_accessed_at' => 'datetime',
            'status' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** Full display name, e.g. "Jane Doe". */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->first_name} {$this->last_name}"));
    }

    /** Avatar image URL built from the configured template (config/app.php "avatar_url"). */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => str_replace(
            '{hash}',
            md5(strtolower(trim((string) $this->email))),
            (string) config('app.avatar_url'),
        ));
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
