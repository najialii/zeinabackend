<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\DeliveryPerson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeliveryPersonController extends Controller
{
    /**
     * Get orders assigned to the authenticated delivery person
     */
    public function myOrders(Request $request)
    {
        $user = Auth::user();
        
        // Find delivery person record for this user
        $deliveryPerson = DeliveryPerson::where('user_id', $user->id)->first();
        
        if (!$deliveryPerson) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery person profile not found'
            ], 404);
        }

        $status = $request->query('status');
        
        $query = Order::with(['user', 'items.product', 'deliveryZone'])
            ->where('delivery_person_id', $deliveryPerson->id);
        
        if ($status) {
            $query->where('status', $status);
        }
        
        $orders = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $orders->map(function($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'total_amount' => $order->total_amount,
                    'payment_method' => $order->payment_method,
                    'payment_status' => $order->payment_status,
                    'shipping_name' => $order->shipping_name,
                    'shipping_phone' => $order->shipping_phone,
                    'shipping_address' => $order->shipping_address,
                    'shipping_city' => $order->shipping_city,
                    'assigned_at' => $order->assigned_at,
                    'created_at' => $order->created_at,
                    'items_count' => $order->items->count(),
                    'delivery_zone' => $order->deliveryZone ? [
                        'id' => $order->deliveryZone->id,
                        'name_en' => $order->deliveryZone->name_en,
                        'name_ar' => $order->deliveryZone->name_ar,
                    ] : null,
                ];
            })
        ]);
    }

    /**
     * Get delivery person dashboard stats
     */
    public function dashboard()
    {
        $user = Auth::user();
        
        $deliveryPerson = DeliveryPerson::where('user_id', $user->id)->first();
        
        if (!$deliveryPerson) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery person profile not found'
            ], 404);
        }

        $totalOrders = Order::where('delivery_person_id', $deliveryPerson->id)->count();
        $pendingOrders = Order::where('delivery_person_id', $deliveryPerson->id)
            ->whereIn('status', ['assigned', 'processing'])->count();
        $completedOrders = Order::where('delivery_person_id', $deliveryPerson->id)
            ->where('status', 'delivered')->count();
        $todayOrders = Order::where('delivery_person_id', $deliveryPerson->id)
            ->whereDate('assigned_at', today())->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_orders' => $totalOrders,
                'pending_orders' => $pendingOrders,
                'completed_orders' => $completedOrders,
                'today_orders' => $todayOrders,
                'delivery_person' => [
                    'id' => $deliveryPerson->id,
                    'name' => $deliveryPerson->name,
                    'phone' => $deliveryPerson->phone,
                ]
            ]
        ]);
    }

    /**
     * Update order status by delivery person
     */
    public function updateOrderStatus(Request $request, $orderId)
    {
        $user = Auth::user();
        
        $deliveryPerson = DeliveryPerson::where('user_id', $user->id)->first();
        
        if (!$deliveryPerson) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery person profile not found'
            ], 404);
        }

        $order = Order::where('id', $orderId)
            ->where('delivery_person_id', $deliveryPerson->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found or not assigned to you'
            ], 404);
        }

        $request->validate([
            'status' => 'required|in:assigned,out_for_delivery,delivered',
            'notes' => 'nullable|string'
        ]);

        $order->status = $request->status;
        
        if ($request->status === 'delivered') {
            $order->delivered_at = now();
        }
        
        if ($request->notes) {
            $order->admin_notes = ($order->admin_notes ? $order->admin_notes . "\n" : '') . 
                                  "[Delivery Person - " . now() . "]: " . $request->notes;
        }
        
        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully',
            'data' => $order
        ]);
    }
}
