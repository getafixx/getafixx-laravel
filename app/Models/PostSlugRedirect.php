<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An old address of a blog post, as in Not That Spicy's SlugRedirect: a rename leaves a 301 to the post's current
 * address, a delete leaves 410 Gone. The row names the post, not a URL, so a chain of renames is one step.
 */
class PostSlugRedirect extends Model
{
    protected $fillable = ['from_slug', 'post_id'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
