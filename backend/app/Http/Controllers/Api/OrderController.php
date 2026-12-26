<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductSerialKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private function currentUserId(Request $request): int
    {
        return $request->user()->id;
    }

    public function index(Request $request)
    {
        $userId = $this->currentUserId($request);

        $orders = Order::query()
            ->with(['items.product', 'items.serialKeys'])
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => '訂單列表取得成功',
            'data' => $orders,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $userId = $this->currentUserId($request);
        $items = collect($validated['items'])->groupBy('product_id')->map(
            fn ($group) => (int) $group->sum('quantity')
        );

        $order = DB::transaction(function () use ($items, $userId) {
            $totalAmount = 0;

            $order = Order::create([
                'user_id' => $userId,
                'order_number' => 'ORD-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'total_amount' => 0,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            foreach ($items as $productId => $quantity) {
                $product = Product::query()
                    ->lockForUpdate()
                    ->find($productId);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => '購物車中有商品已下架或不存在，請移除後再結帳。',
                    ]);
                }

                if ($product->type === 'file' && $quantity > 1) {
                    throw ValidationException::withMessages([
                        'items' => "商品「{$product->name}」為檔案下載型商品，每筆訂單限購 1 份。",
                    ]);
                }

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                ]);

                $totalAmount += $product->price * $quantity;

                if ($product->type === 'serial_key') {
                    $keys = ProductSerialKey::query()
                        ->where('product_id', $product->id)
                        ->where('is_sold', false)
                        ->lockForUpdate()
                        ->take($quantity)
                        ->get();

                    if ($keys->count() < $quantity) {
                        throw ValidationException::withMessages([
                            'items' => "商品「{$product->name}」序號庫存不足。",
                        ]);
                    }

                    foreach ($keys as $key) {
                        $key->update([
                            'is_sold' => true,
                            'order_item_id' => $orderItem->id,
                        ]);
                    }
                }
            }

            $order->update(['total_amount' => $totalAmount]);

            return $order->load(['items.product', 'items.serialKeys']);
        });

        return response()->json([
            'status' => 'success',
            'message' => '結帳成功',
            'data' => $order,
        ], 201);
    }

    public function download(Request $request, int $id)
    {
        $userId = $this->currentUserId($request);
        $orderItem = OrderItem::query()
            ->with(['order', 'product'])
            ->findOrFail($id);

        if ((int) $orderItem->order->user_id !== (int) $userId) {
            return response()->json([
                'status' => 'error',
                'message' => '無權下載此商品',
                'data' => null,
            ], 403);
        }

        if ($orderItem->product->type !== 'file' || ! $orderItem->product->file_path) {
            return response()->json([
                'status' => 'error',
                'message' => '此訂單項目沒有可下載檔案',
                'data' => null,
            ], 404);
        }

        if (! Storage::disk('local')->exists($orderItem->product->file_path)) {
            return response()->json([
                'status' => 'error',
                'message' => '下載檔案不存在',
                'data' => null,
            ], 404);
        }

        $filePath = $orderItem->product->file_path;
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        $downloadName = preg_replace('/[\\\\\/:*?"<>|]+/u', '_', $orderItem->product->name)
            .($extension !== '' ? '.'.$extension : '');

        return Storage::disk('local')->download($filePath, $downloadName);
    }
}
