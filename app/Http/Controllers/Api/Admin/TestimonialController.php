<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTestimonialRequest;
use App\Http\Requests\Admin\UpdateTestimonialRequest;
use App\Http\Resources\TestimonialResource;
use App\Http\Traits\ApiResponse;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Testimonial::with(['product', 'customer']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        if ($productId = $request->input('product_id')) {
            $query->where('product_id', $productId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reviewer_name', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $sortField = in_array($request->input('sort_by'), ['rating', 'status', 'created_at'])
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = $request->input('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $testimonials = $query->orderBy($sortField, $sortDir)->paginate($request->input('per_page', 15));

        return $this->paginatedSuccess(
            $testimonials,
            TestimonialResource::collection($testimonials),
            'Testimonials retrieved'
        );
    }

    public function store(StoreTestimonialRequest $request): JsonResponse
    {
        $testimonial = Testimonial::create($request->validated());

        return $this->created(
            new TestimonialResource($testimonial->load('product')),
            'Testimonial created'
        );
    }

    public function show(Testimonial $testimonial): JsonResponse
    {
        return $this->success(
            new TestimonialResource($testimonial->load(['product', 'customer', 'order'])),
            'Testimonial retrieved'
        );
    }

    public function update(UpdateTestimonialRequest $request, Testimonial $testimonial): JsonResponse
    {
        $testimonial->update($request->validated());

        return $this->success(
            new TestimonialResource($testimonial->fresh()->load('product')),
            'Testimonial updated'
        );
    }

    public function destroy(Testimonial $testimonial): JsonResponse
    {
        $testimonial->delete();

        return $this->noContent('Testimonial deleted');
    }

    public function approve(Testimonial $testimonial): JsonResponse
    {
        $testimonial->update(['status' => 'approved']);

        return $this->success(
            new TestimonialResource($testimonial->fresh()),
            'Testimonial approved'
        );
    }

    public function reject(Testimonial $testimonial): JsonResponse
    {
        $testimonial->update(['status' => 'rejected']);

        return $this->success(
            new TestimonialResource($testimonial->fresh()),
            'Testimonial rejected'
        );
    }

    public function toggleFeatured(Testimonial $testimonial): JsonResponse
    {
        $testimonial->update(['is_featured' => ! $testimonial->is_featured]);

        return $this->success(
            new TestimonialResource($testimonial->fresh()),
            'Featured status toggled'
        );
    }
}
