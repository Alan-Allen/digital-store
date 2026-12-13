<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSerialKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminProductController extends Controller
{
    public function index()
    {
        $products = Product::withTrashed()
            ->with('category')
            ->withCount('availableSerialKeys as available_stock')
            ->withCount('serialKeys as total_keys')
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => '後台商品列表取得成功',
            'data' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'type' => ['required', Rule::in(['file', 'serial_key'])],
            'file' => ['nullable', 'file', 'max:20480'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $filePath = null;
        if ($request->hasFile('file') && $validated['type'] === 'file') {
            $filePath = $request->file('file')->store('products', 'local');
        }

        $coverImagePath = null;
        if ($request->hasFile('cover_image')) {
            $coverImagePath = $request->file('cover_image')->store('covers', 'public');
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'type' => $validated['type'],
            'file_path' => $filePath,
            'cover_image' => $coverImagePath,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => '商品新增成功',
            'data' => $product,
        ], 201);
    }

    public function toggleActive(int $id)
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => ! $product->is_active]);

        return response()->json([
            'status' => 'success',
            'message' => '商品上下架狀態已切換',
            'data' => $product,
        ]);
    }

    public function importKeys(Request $request, int $id)
    {
        $product = Product::findOrFail($id);

        if ($product->type !== 'serial_key') {
            return response()->json([
                'status' => 'error',
                'message' => '此商品不是序號商品',
                'data' => null,
            ], 422);
        }

        $serialCodes = $request->input('serial_codes');

        if (is_string($request->input('keys_text'))) {
            $serialCodes = preg_split('/\r\n|\r|\n/', $request->input('keys_text')) ?: [];
        }

        $validated = validator(['serial_codes' => $serialCodes], [
            'serial_codes' => ['required', 'array', 'min:1'],
            'serial_codes.*' => [
                'required',
                'string',
                'max:255',
                'distinct',
                'unique:product_serial_keys,serial_code',
            ],
        ]);

        $validated->after(function ($validator) use ($serialCodes) {
            if (is_array($serialCodes)) {
                foreach ($serialCodes as $serialCode) {
                    if (trim((string) $serialCode) === '') {
                        $validator->errors()->add('serial_codes', '序號不能包含空白項目。');
                    }
                }
            }
        });

        $validated = $validated->validate();

        DB::transaction(function () use ($product, $validated) {
            foreach ($validated['serial_codes'] as $serialCode) {
                ProductSerialKey::create([
                    'product_id' => $product->id,
                    'serial_code' => trim($serialCode),
                    'is_sold' => false,
                ]);
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => '序號匯入成功',
            'data' => [
                'imported_count' => count($validated['serial_codes']),
            ],
        ], 201);
    }

    public function destroy(int $id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => '商品已軟刪除',
            'data' => null,
        ]);
    }
}
