<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePremiumAccountRequest;
use App\Http\Requests\Admin\UpdatePremiumAccountRequest;
use App\Http\Resources\PremiumAccountResource;
use App\Http\Traits\ApiResponse;
use App\Models\PremiumAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PremiumAccountController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = PremiumAccount::with('product');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($productId = $request->input('product_id')) {
            $query->where('product_id', $productId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        $sortField = in_array($request->input('sort_by'), ['status', 'created_at'])
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = $request->input('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $accounts = $query->orderBy($sortField, $sortDir)->paginate($request->input('per_page', 15));

        return $this->paginatedSuccess(
            $accounts,
            PremiumAccountResource::collection($accounts),
            'Premium accounts retrieved'
        );
    }

    public function store(StorePremiumAccountRequest $request): JsonResponse
    {
        $account = PremiumAccount::create($request->validated());

        return $this->created(
            new PremiumAccountResource($account->load('product')),
            'Premium account created'
        );
    }

    public function show(PremiumAccount $premiumAccount): JsonResponse
    {
        return $this->success(
            new PremiumAccountResource($premiumAccount->load(['product', 'order.customer'])),
            'Premium account retrieved'
        );
    }

    public function update(UpdatePremiumAccountRequest $request, PremiumAccount $premiumAccount): JsonResponse
    {
        $premiumAccount->update($request->validated());

        return $this->success(
            new PremiumAccountResource($premiumAccount->fresh()->load('product')),
            'Premium account updated'
        );
    }

    public function destroy(PremiumAccount $premiumAccount): JsonResponse
    {
        $premiumAccount->delete();

        return $this->noContent('Premium account deleted');
    }
}
