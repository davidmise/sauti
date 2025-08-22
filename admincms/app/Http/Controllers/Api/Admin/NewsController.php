<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = News::query();

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // Category filter
        if ($request->has('category') && !empty($request->category)) {
            $query->where('category', $request->category);
        }

        // Featured filter
        if ($request->has('featured') && !empty($request->featured)) {
            $query->where('featured', $request->featured === 'true');
        }

        // Date range filter
        if ($request->has('date_from') && !empty($request->date_from)) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && !empty($request->date_to)) {
            $query->where('created_at', '<=', $request->date_to . ' 23:59:59');
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $news = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $news->items(),
            'meta' => [
                'current_page' => $news->currentPage(),
                'per_page' => $news->perPage(),
                'total' => $news->total(),
                'last_page' => $news->lastPage(),
            ]
        ]);
    }

    public function show(News $news): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $news
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'category' => 'required|string|max:100',
            'status' => 'required|in:published,draft,archived',
            'featured' => 'boolean',
            'publish_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'tags' => 'nullable|string',
        ]);

        $slug = Str::slug($request->title);
        $originalSlug = $slug;
        $counter = 1;

        // Ensure unique slug
        while (News::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $newsData = [
            'title' => $request->title,
            'slug' => $slug,
            'content' => $request->content,
            'excerpt' => $request->excerpt ?: Str::limit(strip_tags($request->content), 200),
            'category' => $request->category,
            'status' => $request->status,
            'featured' => $request->boolean('featured', false),
            'publish_date' => $request->publish_date ?: now(),
            'meta_title' => $request->meta_title,
            'meta_description' => $request->meta_description,
            'tags' => $request->tags,
            'author_id' => Auth::id(),
        ];

        // Handle image upload
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('uploads/news'), $imageName);
            $newsData['image'] = 'uploads/news/' . $imageName;
        }

        $news = News::create($newsData);

        return response()->json([
            'status' => 'success',
            'message' => 'News article created successfully',
            'data' => $news
        ], 201);
    }

    public function update(Request $request, News $news): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'category' => 'required|string|max:100',
            'status' => 'required|in:published,draft,archived',
            'featured' => 'boolean',
            'publish_date' => 'nullable|date',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'tags' => 'nullable|string',
        ]);

        // Update slug if title changed
        $slug = $news->slug;
        if ($request->title !== $news->title) {
            $slug = Str::slug($request->title);
            $originalSlug = $slug;
            $counter = 1;

            // Ensure unique slug (excluding current news)
            while (News::where('slug', $slug)->where('id', '!=', $news->id)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
        }

        $newsData = [
            'title' => $request->title,
            'slug' => $slug,
            'content' => $request->content,
            'excerpt' => $request->excerpt ?: Str::limit(strip_tags($request->content), 200),
            'category' => $request->category,
            'status' => $request->status,
            'featured' => $request->boolean('featured', false),
            'publish_date' => $request->publish_date ?: $news->publish_date,
            'meta_title' => $request->meta_title,
            'meta_description' => $request->meta_description,
            'tags' => $request->tags,
        ];

        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image
            if ($news->image && file_exists(public_path($news->image))) {
                unlink(public_path($news->image));
            }

            $image = $request->file('image');
            $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('uploads/news'), $imageName);
            $newsData['image'] = 'uploads/news/' . $imageName;
        }

        $news->update($newsData);

        return response()->json([
            'status' => 'success',
            'message' => 'News article updated successfully',
            'data' => $news
        ]);
    }

    public function destroy(News $news): JsonResponse
    {
        // Delete associated image
        if ($news->image && file_exists(public_path($news->image))) {
            unlink(public_path($news->image));
        }

        $news->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'News article deleted successfully'
        ]);
    }

    public function updateStatus(Request $request, News $news): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:published,draft,archived'
        ]);

        $news->update(['status' => $request->status]);

        return response()->json([
            'status' => 'success',
            'message' => 'News status updated successfully',
            'data' => $news
        ]);
    }

    public function toggleFeatured(News $news): JsonResponse
    {
        $news->update(['featured' => !$news->featured]);

        return response()->json([
            'status' => 'success',
            'message' => 'Featured status updated successfully',
            'data' => $news
        ]);
    }

    public function getCategories(): JsonResponse
    {
        $categories = News::distinct()
                         ->where('category', '!=', '')
                         ->whereNotNull('category')
                         ->pluck('category')
                         ->sort()
                         ->values();

        return response()->json([
            'status' => 'success',
            'data' => $categories
        ]);
    }
}
