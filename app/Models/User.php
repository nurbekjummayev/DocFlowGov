<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<SectionAssignment, $this>
     */
    public function sectionAssignments(): HasMany
    {
        return $this->hasMany(SectionAssignment::class);
    }

    /**
     * @return BelongsToMany<Section, $this>
     */
    public function assignedSections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'section_assignments')
            ->withPivot(['status', 'viewed_at', 'completed_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<SectionComment, $this>
     */
    public function sectionComments(): HasMany
    {
        return $this->hasMany(SectionComment::class);
    }
}
