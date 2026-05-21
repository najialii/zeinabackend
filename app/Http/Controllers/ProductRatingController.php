<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductRating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductRatingController extends Controller
{
    /**
     * Get all ratings for a product.
     */
    public function index($productId)
    {
        $product = Product::findOrFail($productId);
        
        $ratings = $product->ratings()
            ->with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $ratings,
            'average_rating' => $product->average_rating,
            'rating_count' => $product->rating_count,
        ]);
    }

    /**
     * Store a new rating for a product.
     */
    public function store(Request $request, $productId)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $product = Product::findOrFail($productId);

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        // Check if user already rated this product
        $existingRating = ProductRating::where('product_id', $productId)
            ->where('user_id', $user->id)
            ->first();

        if ($existingRating) {
            return response()->json([
                'success' => false,
                'message' => 'You have already rated this product'
            ], 422);
        }

        $rating = ProductRating::create([
            'product_id' => $productId,
            'user_id' => $user->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rating created successfully',
            'data' => $rating->load('user:id,name,email')
        ], 201);
    }

    /**
     * Update a rating.
     */
    public function update(Request $request, $ratingId)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $rating = ProductRating::findOrFail($ratingId);

        if ($rating->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $rating->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Rating updated successfully',
            'data' => $rating->load('user:id,name,email')
        ]);
    }

    /**
     * Delete a rating.
     */
    public function destroy($ratingId)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $rating = ProductRating::findOrFail($ratingId);

        if ($rating->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $rating->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rating deleted successfully'
        ]);
    }

    /**
     * Mark a rating as helpful.
     */
    public function markHelpful($ratingId)
    {
        $rating = ProductRating::findOrFail($ratingId);
        $rating->increment('helpful_count');

        return response()->json([
            'success' => true,
            'message' => 'Rating marked as helpful',
            'helpful_count' => $rating->helpful_count
        ]);
    }
}
