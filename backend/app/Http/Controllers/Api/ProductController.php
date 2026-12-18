<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function categories()
    {
        return response()->json([
            'status' => 'success',
            'message' => '分類列表取得成功',
            'data' => Category::query()->orderBy('id')->get(),
        ]);
    }

    public function index(Request $request)
    {
        $products = Product::query()
            ->with('category')
            ->withCount([
                'availableSerialKeys as available_stock',
            ])
            ->when($request->filled('category_id'), fn ($query) => $query->where(
                'category_id',
                $request->integer('category_id')
            ))
            ->when($request->filled('search'), fn ($query) => $query->where(
                'name',
                'like',
                '%'.$request->string('search')->toString().'%'
            ))
            ->where('is_active', true)
            ->latest()
            ->paginate(min(max($request->integer('per_page', 12), 1), 50));

        return response()->json([
            'status' => 'success',
            'message' => '商品列表取得成功',
            'data' => $products,
        ]);
    }

    public function show(int $id)
    {
        $product = Product::query()
            ->with('category')
            ->withCount('availableSerialKeys as available_stock')
            ->where('is_active', true)
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'message' => '商品資料取得成功',
            'data' => $product,
        ]);
    }
}
