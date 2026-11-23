<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $this->business($request);
        $categories = Category::query()
            ->whereNull('business_id')
            ->orderBy('name')
            ->get();

        return $this->success(CategoryResource::collection($categories), 'Categories retrieved successfully');
    }
}
