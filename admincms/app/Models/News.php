<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    use HasFactory;

    protected $table = 'news';

    protected $fillable = [
        'title',
        'content',
        'excerpt',
        'category_id',
        'is_published',
        'is_featured',
        'image_path',
        'publish_date',
        'read_more_link',
    ];

    protected $casts = [
        'publish_date' => 'datetime',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];

    protected $dates = [
        'publish_date',
    ];

    /**
     * Remove the author relationship since the table doesn't have author_id
     */

    /**
     * Scope for published articles
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true)
                     ->where('publish_date', '<=', now());
    }

    /**
     * Scope for featured articles
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope for specific category
     */
    public function scopeCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Get the URL attribute
     */
    public function getUrlAttribute()
    {
        return url("/news/{$this->id}");
    }

    /**
     * Get formatted publish date
     */
    public function getFormattedDateAttribute()
    {
        return $this->publish_date->format('F d, Y');
    }

    /**
     * Get reading time estimate
     */
    public function getReadingTimeAttribute()
    {
        $wordCount = str_word_count(strip_tags($this->content));
        $minutes = ceil($wordCount / 200); // Average reading speed
        return $minutes . ' min read';
    }

    /**
     * Get excerpt with fallback
     */
    public function getExcerptAttribute($value)
    {
        if (!empty($value)) {
            return $value;
        }

        return \Illuminate\Support\Str::limit(strip_tags($this->content), 200);
    }
}
