<?php

namespace App\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A blog post (GFX-011), modelled on Not That Spicy's Post: title, address name (slug), excerpt, cover image,
 * body from the rich editor, category, tags, draft/published and a date. A published post with a later date
 * appears by itself once the date comes. Renaming the slug keeps the old address as a redirect.
 */
class Post extends Model
{
    use HasFactory;

    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const STATUSES = [self::DRAFT => 'Draft', self::PUBLISHED => 'Published'];

    /** Addresses under /blog that are the site's own. */
    public const RESERVED_SLUGS = ['feed', 'category', 'tag', 'page'];

    protected $fillable = ['title', 'slug', 'excerpt', 'cover_image', 'cover_alt', 'body', 'post_category_id', 'tags',
        'status', 'published_at', 'seo_title', 'seo_description'];

    protected $attributes = ['status' => self::DRAFT];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            $post->slug = static::uniqueSlug($post->slug ?: $post->title, $post->id);

            if ($post->status === self::PUBLISHED && ! $post->published_at) {
                $post->published_at = now();
            }
        });

        static::saved(function (Post $post) {
            if ($post->wasChanged('slug') && filled($old = $post->getOriginal('slug'))) {
                PostSlugRedirect::updateOrCreate(['from_slug' => $old], ['post_id' => $post->id]);
            }

            PostSlugRedirect::where('from_slug', $post->slug)->delete();
        });

        static::deleting(function (Post $post) {
            PostSlugRedirect::where('post_id', $post->id)->update(['post_id' => null]);
            PostSlugRedirect::updateOrCreate(['from_slug' => $post->slug], ['post_id' => null]);
        });
    }

    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($text), 100, '') ?: 'post';

        if (in_array($base, self::RESERVED_SLUGS, true)) {
            $base .= '-post';
        }

        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /** Published and its date has come. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', self::PUBLISHED)->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === self::PUBLISHED && $this->published_at && $this->published_at->lte(now());
    }

    public function url(): string
    {
        return route('blog.show', $this->slug);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    /** The body as safe HTML (the renderer sanitises it). */
    public function bodyHtml(): string
    {
        return $this->body ? RichContentRenderer::make($this->body)->fileAttachmentsDisk('public')->toHtml() : '';
    }

    /** The excerpt, or the start of the body. */
    public function summary(int $length = 200): string
    {
        return $this->excerpt ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->body))), $length);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 220));
    }
}
