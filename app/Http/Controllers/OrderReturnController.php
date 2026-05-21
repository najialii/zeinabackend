<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class OrderReturnController extends Controller
{
    /**
     * Get all returns (admin)
     */
    public function index(Request $request)
    {
        $query = OrderReturn::with(['order.items.product', 'user']);

        // Filter by status
        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('return_number', 'like', "%{$request->search}%")
                  ->orWhereHas('order', function($orderQuery) use ($request) {
                      $orderQuery->where('order_number', 'like', "%{$request->search}%");
                  });
            });
        }

        $perPage = $request->per_page ?? 20;
        $returns = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($returns);
    }

    /**
     * Get single return
     */
    public function show($id)
    {
        $return = OrderReturn::with(['order.items.product', 'user'])->findOrFail($id);

        // Check authorization
        if (auth()->check() && 
            !in_array(auth()->user()->role, ['tenant_admin', 'super_admin', 'admin'], true) && 
            $return->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $return
        ]);
    }

    /**
     * Create return request (customer)
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'reason' => 'required|in:defective,wrong_item,not_as_described,damaged,changed_mind,other',
            'description' => 'required|string|min:10',
            'contact_phone' => 'required|string',
            'images' => 'nullable|array|max:5',
            'images.*' => 'nullable|string', // Base64 or URL
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $order = Order::findOrFail($request->order_id);

            // Check if order can be returned (delivered within 7 days)
            if ($order->status !== 'delivered') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only delivered orders can be returned'
                ], 400);
            }

            if ($order->delivered_at && $order->delivered_at->diffInDays(now()) > 7) {
                return response()->json([
                    'success' => false,
                    'message' => 'Return period has expired (7 days from delivery)'
                ], 400);
            }

            // Check if return already exists
            $existingReturn = OrderReturn::where('order_id', $order->id)
                ->whereIn('status', ['pending', 'approved', 'processing'])
                ->first();

            if ($existingReturn) {
                return response()->json([
                    'success' => false,
                    'message' => 'A return request already exists for this order'
                ], 400);
            }

            // Process images if provided
            $imageUrls = [];
            if ($request->images) {
                foreach ($request->images as $index => $image) {
                    // If it's a base64 image, save it
                    if (strpos($image, 'data:image') === 0) {
                        $imageUrls[] = $this->saveBase64Image($image, $order->order_number, $index);
                    } else {
                        $imageUrls[] = $image;
                    }
                }
            }

            $return = OrderReturn::create([
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'return_number' => 'RET-' . strtoupper(Str::random(10)),
                'status' => 'pending',
                'reason' => $request->reason,
                'description' => $request->description,
                'contact_phone' => $request->contact_phone,
                'images' => $imageUrls,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Return request submitted successfully',
                'data' => $return->load('order')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to create return request', [
                'error' => $e->getMessage(),
                'order_id' => $request->order_id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create return request',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update return status (admin)
     */
    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,approved,rejected,processing,completed',
            'admin_notes' => 'nullable|string',
            'refund_amount' => 'nullable|numeric|min:0',
            'refund_method' => 'nullable|in:original,store_credit,exchange',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $return = OrderReturn::findOrFail($id);

            $updateData = [
                'status' => $request->status,
            ];

            if ($request->has('admin_notes')) {
                $updateData['admin_notes'] = $request->admin_notes;
            }

            // Set timestamps based on status
            switch ($request->status) {
                case 'approved':
                    $updateData['approved_at'] = now();
                    break;
                case 'rejected':
                    $updateData['rejected_at'] = now();
                    break;
                case 'completed':
                    $updateData['completed_at'] = now();
                    if ($request->has('refund_amount')) {
                        $updateData['refund_amount'] = $request->refund_amount;
                    }
                    if ($request->has('refund_method')) {
                        $updateData['refund_method'] = $request->refund_method;
                    }
                    // Update order status to returned
                    $return->order->update(['status' => 'returned']);
                    break;
            }

            $return->update($updateData);

            \Log::info('Return status updated', [
                'return_id' => $return->id,
                'return_number' => $return->return_number,
                'new_status' => $request->status,
                'updated_by' => auth()->user()->email,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Return status updated successfully',
                'data' => $return->load(['order', 'user'])
            ]);

        } catch (\Exception $e) {
            \Log::error('Failed to update return status', [
                'return_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update return status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's returns
     */
    public function userReturns(Request $request)
    {
        $returns = OrderReturn::with(['order.items.product'])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($returns);
    }

    /**
     * Save base64 image
     */
    private function saveBase64Image($base64String, $orderNumber, $index)
    {
        // Extract the image data
        $image = str_replace('data:image/png;base64,', '', $base64String);
        $image = str_replace('data:image/jpg;base64,', '', $image);
        $image = str_replace('data:image/jpeg;base64,', '', $image);
        $image = str_replace(' ', '+', $image);
        
        $imageName = 'return_' . $orderNumber . '_' . $index . '_' . time() . '.jpg';
        $path = public_path('storage/returns/' . $imageName);
        
        // Create directory if it doesn't exist
        if (!file_exists(public_path('storage/returns'))) {
            mkdir(public_path('storage/returns'), 0755, true);
        }
        
        file_put_contents($path, base64_decode($image));
        
        return '/storage/returns/' . $imageName;
    }
}
