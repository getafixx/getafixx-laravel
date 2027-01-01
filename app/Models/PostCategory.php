<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PostCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    protected static function booted(): void
    {
        static::saving(function (PostCategory $category) {
            $category->slug = Str::slug($category->slug ?: $category->name) ?: 'category';
        });
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
