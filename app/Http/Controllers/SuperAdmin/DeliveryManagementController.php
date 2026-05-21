<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryPerson;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class DeliveryManagementController extends Controller
{
    /**
     * Get delivery dashboard overview with statistics.
     */
    public function dashboard()
    {
        $stats = [
            'total_personnel' => DeliveryPerson::count(),
            'active_personnel' => DeliveryPerson::active()->count(),
            'inactive_personnel' => DeliveryPerson::where('is_active', false)->count(),
            
            'orders_assigned_today' => Order::whereNotNull('delivery_person_id')
                ->whereDate('assigned_at', today())
                ->count(),
            
            'orders_delivered_today' => Order::whereDate('delivered_at', today())->count(),
            
            'pending_assignments' => Order::whereNull('delivery_person_id')
                ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                ->count(),
            
            'out_for_delivery' => Order::where('status', 'out_for_delivery')->count(),
        ];

        // Get personnel with their current workload
        $personnel = DeliveryPerson::withCount([
            'orders as active_orders_count' => function ($query) {
                $query->whereIn('status', ['assigned', 'out_for_delivery']);
            },
            'orders as delivered_today_count' => function ($query) {
                $query->whereDate('delivered_at', today());
            },
            'orders as total_delivered_count' => function ($query) {
                $query->where('status', 'delivered');
            }
        ])->orderBy('is_active', 'desc')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'personnel' => $personnel
            ]
        ]);
    }

    /**
     * Get all delivery personnel with filters.
     */
    public function index(Request $request)
    {
        $query = DeliveryPerson::query();

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('telegram_username', 'like', "%{$search}%");
            });
        }

        // Add order counts
        $query->withCount([
            'orders as active_orders_count' => function ($q) {
                $q->whereIn('status', ['assigned', 'out_for_delivery']);
            },
            'orders as delivered_count' => function ($q) {
                $q->where('status', 'delivered');
            }
        ]);

        $personnel = $query->orderBy('is_active', 'desc')
                          ->orderBy('name')
                          ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $personnel
        ]);
    }

    /**
     * Get single delivery person with detailed info.
     */
    public function show($id)
    {
        $person = DeliveryPerson::withCount([
            'orders as active_orders_count' => function ($query) {
                $query->whereIn('status', ['assigned', 'out_for_delivery']);
            },
            'orders as delivered_count' => function ($query) {
                $query->where('status', 'delivered');
            }
        ])->findOrFail($id);

        // Get recent orders
        $recentOrders = $person->orders()
            ->with(['user', 'items.product'])
            ->latest()
            ->take(10)
            ->get();

        // Get active orders
        $activeOrders = $person->orders()
            ->with(['user', 'items.product'])
            ->whereIn('status', ['assigned', 'out_for_delivery'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'person' => $person,
                'recent_orders' => $recentOrders,
                'active_orders' => $activeOrders
            ]
        ]);
    }

    /**
     * Create new delivery person.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'telegram_chat_id' => 'nullable|string|max:255',
            'telegram_username' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $deliveryPerson = DeliveryPerson::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Delivery person created successfully',
            'data' => $deliveryPerson
        ], 201);
    }

    /**
     * Update delivery person.
     */
    public function update(Request $request, $id)
    {
        $deliveryPerson = DeliveryPerson::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'telegram_chat_id' => 'nullable|string|max:255',
            'telegram_username' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $deliveryPerson->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Delivery person updated successfully',
            'data' => $deliveryPerson
        ]);
    }

    /**
     * Delete delivery person.
     */
    public function destroy($id)
    {
        $deliveryPerson = DeliveryPerson::findOrFail($id);

        // Check if has active orders
        $activeOrders = $deliveryPerson->orders()
            ->whereIn('status', ['assigned', 'out_for_delivery'])
            ->count();

        if ($activeOrders > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete delivery person with active orders'
            ], 400);
        }

        $deliveryPerson->delete();

        return response()->json([
            'success' => true,
            'message' => 'Delivery person deleted successfully'
        ]);
    }

    /**
     * Assign order to delivery person.
     */
    public function assignOrder(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'delivery_notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $deliveryPerson = DeliveryPerson::findOrFail($id);
        $order = Order::findOrFail($request->order_id);

        // Check if already assigned
        if ($order->delivery_person_id) {
            return response()->json([
                'success' => false,
                'message' => 'Order is already assigned to another delivery person'
            ], 400);
        }

        // Assign order
        $order->update([
            'delivery_person_id' => $deliveryPerson->id,
            'assigned_at' => now(),
            'status' => 'out_for_delivery',
            'delivery_notes' => $request->delivery_notes
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order assigned successfully',
            'data' => $order->load('deliveryPerson')
        ]);
    }

    /**
     * Bulk assign orders to delivery person.
     */
    public function bulkAssignOrders(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'required|integer|exists:orders,id',
            'delivery_notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $deliveryPerson = DeliveryPerson::findOrFail($id);
        $successCount = 0;
        $failedOrders = [];

        DB::beginTransaction();
        try {
            foreach ($request->order_ids as $orderId) {
                $order = Order::find($orderId);
                
                if (!$order || $order->delivery_person_id) {
                    $failedOrders[] = $orderId;
                    continue;
                }

                $order->update([
                    'delivery_person_id' => $deliveryPerson->id,
                    'assigned_at' => now(),
                    'status' => 'out_for_delivery',
                    'delivery_notes' => $request->delivery_notes
                ]);

                $successCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully assigned {$successCount} orders",
                'data' => [
                    'success_count' => $successCount,
                    'failed_orders' => $failedOrders
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign orders: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unassign order from delivery person.
     */
    public function unassignOrder(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::findOrFail($request->order_id);

        if ($order->delivery_person_id != $id) {
            return response()->json([
                'success' => false,
                'message' => 'Order is not assigned to this delivery person'
            ], 400);
        }

        $order->update([
            'delivery_person_id' => null,
            'assigned_at' => null,
            'status' => 'ready',
            'delivery_notes' => null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order unassigned successfully'
        ]);
    }

    /**
     * Get unassigned orders ready for delivery.
     */
    public function getUnassignedOrders(Request $request)
    {
        $query = Order::with(['user', 'items.product'])
            ->whereNull('delivery_person_id')
            ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready']);

        // Filter by date
        if ($request->has('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('shipping_name', 'like', "%{$search}%")
                  ->orWhere('shipping_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->latest()->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * Get delivery performance statistics.
     */
    public function getPerformanceStats(Request $request)
    {
        $startDate = $request->start_date ?? now()->subDays(30);
        $endDate = $request->end_date ?? now();

        $personnel = DeliveryPerson::withCount([
            'orders as total_deliveries' => function ($query) use ($startDate, $endDate) {
                $query->where('status', 'delivered')
                      ->whereBetween('delivered_at', [$startDate, $endDate]);
            }
        ])->get();

        $overallStats = [
            'total_deliveries' => Order::where('status', 'delivered')
                ->whereBetween('delivered_at', [$startDate, $endDate])
                ->count(),
            
            'average_delivery_time' => Order::where('status', 'delivered')
                ->whereBetween('delivered_at', [$startDate, $endDate])
                ->whereNotNull('assigned_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, assigned_at, delivered_at)) as avg_time')
                ->value('avg_time'),
            
            'on_time_deliveries' => Order::where('status', 'delivered')
                ->whereBetween('delivered_at', [$startDate, $endDate])
                ->whereNotNull('assigned_at')
                ->whereRaw('TIMESTAMPDIFF(HOUR, assigned_at, delivered_at) <= 24')
                ->count()
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'overall' => $overallStats,
                'personnel' => $personnel
            ]
        ]);
    }
}
