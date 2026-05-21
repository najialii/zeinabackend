<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryZoneController extends Controller
{
    /**
     * Get all delivery zones.
     */
    public function index(Request $request)
    {
        $query = DeliveryZone::query();

        // Filter by country
        if ($request->has('country')) {
            $query->byCountry($request->country);
        }

        // Filter by status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name_en', 'like', "%{$search}%")
                  ->orWhere('name_ar', 'like', "%{$search}%");
            });
        }

        $zones = $query->ordered()->get();

        return response()->json([
            'success' => true,
            'data' => $zones
        ]);
    }

    /**
     * Get single delivery zone.
     */
    public function show($id)
    {
        $zone = DeliveryZone::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $zone
        ]);
    }

    /**
     * Create new delivery zone.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name_en' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'delivery_rate' => 'required|numeric|min:0',
            'estimated_delivery_days' => 'required|integer|min:1',
            'country' => 'sometimes|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $zone = DeliveryZone::create([
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'country' => $request->country ?? 'Egypt',
            'delivery_rate' => $request->delivery_rate,
            'estimated_delivery_days' => $request->estimated_delivery_days,
            'is_active' => true,
            'sort_order' => DeliveryZone::max('sort_order') + 1
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Province added successfully',
            'data' => $zone
        ], 201);
    }

    /**
     * Update delivery zone.
     */
    public function update(Request $request, $id)
    {
        $zone = DeliveryZone::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name_en' => 'sometimes|string|max:255',
            'name_ar' => 'sometimes|string|max:255',
            'delivery_rate' => 'sometimes|numeric|min:0',
            'estimated_delivery_days' => 'sometimes|integer|min:1',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $zone->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Delivery zone updated successfully',
            'data' => $zone
        ]);
    }

    /**
     * Bulk update delivery rates.
     */
    public function bulkUpdateRates(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'zones' => 'required|array',
            'zones.*.id' => 'required|exists:delivery_zones,id',
            'zones.*.delivery_rate' => 'required|numeric|min:0',
            'zones.*.estimated_delivery_days' => 'sometimes|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->zones as $zoneData) {
            $updateData = ['delivery_rate' => $zoneData['delivery_rate']];
            
            if (isset($zoneData['estimated_delivery_days'])) {
                $updateData['estimated_delivery_days'] = $zoneData['estimated_delivery_days'];
            }
            
            DeliveryZone::where('id', $zoneData['id'])->update($updateData);
        }

        return response()->json([
            'success' => true,
            'message' => 'Delivery rates updated successfully'
        ]);
    }

    /**
     * Toggle zone active status.
     */
    public function toggleActive(Request $request, $id)
    {
        $zone = DeliveryZone::findOrFail($id);
        
        $zone->update([
            'is_active' => !$zone->is_active
        ]);

        return response()->json([
            'success' => true,
            'message' => $zone->is_active ? 'Zone activated' : 'Zone deactivated',
            'data' => $zone
        ]);
    }

    /**
     * Bulk toggle zones status.
     */
    public function bulkToggle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'zone_ids' => 'required|array',
            'zone_ids.*' => 'required|exists:delivery_zones,id',
            'is_active' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        DeliveryZone::whereIn('id', $request->zone_ids)
            ->update(['is_active' => $request->is_active]);

        $action = $request->is_active ? 'activated' : 'deactivated';
        $count = count($request->zone_ids);

        return response()->json([
            'success' => true,
            'message' => "{$count} province(s) {$action} successfully"
        ]);
    }

    /**
     * Delete delivery zone.
     */
    public function destroy($id)
    {
        $zone = DeliveryZone::findOrFail($id);
        $zone->delete();

        return response()->json([
            'success' => true,
            'message' => 'Province deleted successfully'
        ]);
    }
}
