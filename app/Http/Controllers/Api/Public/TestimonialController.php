<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreTestimonialRequest;
use App\Http\Resources\TestimonialResource;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Testimonial::approved()
            ->with('product')
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at');

        if ($request->boolean('featured')) {
            $query->featured();
        }

        $testimonials = $query->paginate(10);

        return $this->paginatedSuccess(
            $testimonials,
            TestimonialResource::collection($testimonials),
            'Testimonials retrieved successfully'
        );
    }

    public function store(StoreTestimonialRequest $request): JsonResponse
    {
        $data      = $request->validated();
        $order     = null;
        $isVerified = false;

        // If order_code provided, verify it's a real paid/fulfilled order
        if (! empty($data['order_code'])) {
            $order = Order::where('order_code', $data['order_code'])
                ->whereIn('status', ['paid', 'fulfilled'])
                ->first();
            $isVerified = $order !== null;
        }

        $testimonial = Testimonial::create([
            'order_id'             => $order?->id,
            'customer_id'          => $order?->customer_id,
            'product_id'           => $order?->product_id,
            'reviewer_name'        => $data['reviewer_name'],
            'rating'               => $data['rating'],
            'content'              => $data['content'],
            'status'               => 'pending',
            'is_verified_purchase' => $isVerified,
        ]);

        return $this->created(
            new TestimonialResource($testimonial),
            'Testimonial submitted. It will appear after moderation.'
        );
    }
}
