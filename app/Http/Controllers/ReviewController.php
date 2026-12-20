<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $review = $product->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'rating'      => $data['rating'],
                'comment'     => $data['comment'] ?? null,
                'is_approved' => true,
            ],
        );

        // نحافظ على عمود rating القديم متزامناً مع متوسط المراجعات.
        $product->updateQuietly([
            'rating' => round((float) $product->reviews()->avg('rating'), 1),
        ]);

        return back()->with(
            'success',
            $review->wasRecentlyCreated
                ? 'تم نشر تقييمك بنجاح، شكراً لك!'
                : 'تم تحديث تقييمك بنجاح.',
        );
    }

    public function destroy(Request $request, Review $review)
    {
        abort_unless($review->user_id === $request->user()->id, 403);

        $product = $review->product;
        $review->delete();

        if ($product) {
            $product->updateQuietly([
                'rating' => round((float) $product->reviews()->avg('rating'), 1),
            ]);
        }

        return back()->with('success', 'تم حذف تقييمك.');
    }
}
