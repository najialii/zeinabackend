    <?php

    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\AuthController;
    use App\Http\Controllers\CategoryController;
    use App\Http\Controllers\ProductController;
    use App\Http\Controllers\GiftBoxController;
    use App\Http\Controllers\CountryDetectionController;
    use App\Http\Controllers\SuperAdmin\TenantManagementController;

    /*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register API routes for your application. These
    | routes are loaded by the RouteServiceProvider and all of them will
    | be assigned to the "api" middleware group. Make something great!
    |
    */

    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });

    // Health check
    Route::get('/health', function () {
        return response()->json(['status' => 'ok']);
    });

    // Country detection from IP
    Route::get('/detect-country', [CountryDetectionController::class, 'detectCountry']);
    
    // Get all active countries for dropdown
    Route::get('/countries', function () {
        try {
            $countries = App\Models\Country::where('is_active', true)
                ->orderBy('name_en', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $countries
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching countries: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    // Debug route to check subcategories
    Route::get('/debug/subcategories', function () {
        $subcategories = DB::table('subcategories')->get(['id', 'slug', 'category_id']);
        return response()->json($subcategories);
    });

    // Debug route to check recent products
    Route::get('/debug/products', function () {
        $products = DB::table('products')->orderBy('created_at', 'desc')->limit(10)->get();
        return response()->json($products);
    });

    // Simple admin products route for testing with pagination
    Route::get('/debug/admin-products', function (Request $request) {
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);
        
        $query = App\Models\Product::with(['subcategory.category'])->orderBy('created_at', 'desc');
        
        // Apply search filter if provided
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                ->orWhere('sku', 'like', "%$search%")
                ->orWhere('description', 'like', "%$search%");
            });
        }
        
        // Apply status filter if provided
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        
        $products = $query->paginate($perPage, ['*'], 'page', $page);
        
        // Format the products data to include full URLs
        $formattedProducts = $products->getCollection()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'description' => $product->description,
                'price' => (float) $product->price,
                'stock_quantity' => $product->stock_quantity,
                'image_url' => $product->image_url ? url($product->image_url) : null,
                'status' => $product->status,
                'subcategory_id' => $product->subcategory_id,
                'created_at' => $product->created_at,
                'updated_at' => $product->updated_at,
                'subcategory' => $product->subcategory ? [
                    'id' => $product->subcategory->id,
                    'name' => $product->subcategory->name,
                    'category' => $product->subcategory->category ? [
                        'id' => $product->subcategory->category->id,
                        'name' => $product->subcategory->category->name,
                    ] : null,
                ] : null,
            ];
        });
        
        return response()->json([
            'success' => true,
            'data' => $formattedProducts,
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
            'from' => $products->firstItem(),
            'to' => $products->lastItem(),
        ]);
    });

    // Authentication routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
    Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
    Route::middleware('auth:sanctum')->get('/profile', [AuthController::class, 'profile']);
    Route::middleware('auth:sanctum')->post('/change-password', [AuthController::class, 'changePassword']);
    Route::middleware('auth:sanctum')->post('/complete-profile', [AuthController::class, 'completeProfile']);

    // Google OAuth routes
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle']);
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

    // Address routes (protected)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/addresses', [App\Http\Controllers\AddressController::class, 'index']);
        Route::post('/addresses', [App\Http\Controllers\AddressController::class, 'store']);
        Route::put('/addresses/{id}', [App\Http\Controllers\AddressController::class, 'update']);
        Route::delete('/addresses/{id}', [App\Http\Controllers\AddressController::class, 'destroy']);
        Route::post('/addresses/{id}/set-default', [App\Http\Controllers\AddressController::class, 'setDefault']);
    });

    // Wishlist routes (protected)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/wishlist', [App\Http\Controllers\WishlistController::class, 'index']);
        Route::post('/wishlist', [App\Http\Controllers\WishlistController::class, 'store']);
        Route::delete('/wishlist/{productId}', [App\Http\Controllers\WishlistController::class, 'destroy']);
        Route::delete('/wishlist', [App\Http\Controllers\WishlistController::class, 'clear']);
        Route::get('/wishlist/check/{productId}', [App\Http\Controllers\WishlistController::class, 'check']);
    });

    // Cart routes (protected)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/cart', [App\Http\Controllers\CartController::class, 'index']);
        Route::post('/cart', [App\Http\Controllers\CartController::class, 'store']);
        Route::put('/cart/{id}', [App\Http\Controllers\CartController::class, 'update']);
        Route::delete('/cart/{id}', [App\Http\Controllers\CartController::class, 'destroy']);
        Route::delete('/cart', [App\Http\Controllers\CartController::class, 'clear']);
        Route::post('/cart/sync', [App\Http\Controllers\CartController::class, 'sync']);
    });

    // Public API routes
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::get('/categories/slug/{slug}', [CategoryController::class, 'showBySlug']);

    // Public subcategory routes
    Route::get('/subcategories', function () {
        try {
            $subcategories = App\Models\Subcategory::with(['category.translations', 'translations'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($subcategory) {
                    return [
                        'id' => $subcategory->id,
                        'name' => $subcategory->getName('en'),
                        'name_ar' => $subcategory->getName('ar'),
                        'slug' => $subcategory->slug,
                        'description' => $subcategory->getDescription('en'),
                        'description_ar' => $subcategory->getDescription('ar'),
                        'category_id' => $subcategory->category_id,
                        'category' => $subcategory->category ? [
                            'id' => $subcategory->category->id,
                            'name' => $subcategory->category->getName('en'),
                            'name_ar' => $subcategory->category->getName('ar'),
                        ] : null,
                    ];
                });

            return response()->json($subcategories);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching subcategories: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    // Featured subcategories with products
    Route::get('/subcategories/featured', function () {
        try {
            $featuredSubcategories = App\Models\Subcategory::with(['category.translations', 'translations', 'products'])
                ->featured()
                ->orderedByFeatured()
                ->get()
                ->map(function($subcategory) {
                    // Get featured products for this subcategory
                    $products = $subcategory->getFeaturedProducts(4)->map(function($product) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'slug' => $product->slug,
                            'price' => $product->price,
                            'image_url' => $product->image_url,
                            'status' => $product->status,
                        ];
                    });

                    return [
                        'id' => $subcategory->id,
                        'name' => $subcategory->getName('en'),
                        'name_ar' => $subcategory->getName('ar'),
                        'slug' => $subcategory->slug,
                        'description' => $subcategory->getDescription('en'),
                        'description_ar' => $subcategory->getDescription('ar'),
                        'category_id' => $subcategory->category_id,
                        'featured_sort_order' => $subcategory->featured_sort_order,
                        'category' => $subcategory->category ? [
                            'id' => $subcategory->category->id,
                            'name' => $subcategory->category->getName('en'),
                            'name_ar' => $subcategory->category->getName('ar'),
                        ] : null,
                        'products' => $products,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $featuredSubcategories
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching featured subcategories: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    // Public product routes
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/products/slug/{slug}', [ProductController::class, 'showBySlug']);
    Route::get('/products/slug/{slug}/related', [ProductController::class, 'getRelatedProducts']);

    // Gift Box routes (works for both authenticated and guest users)
    Route::get('/gift-box', [GiftBoxController::class, 'getCurrent']);
    Route::post('/gift-box/items', [GiftBoxController::class, 'addItem']);
    Route::put('/gift-box/items/{id}', [GiftBoxController::class, 'updateItem']);
    Route::delete('/gift-box/items/{id}', [GiftBoxController::class, 'removeItem']);
    Route::put('/gift-box/message', [GiftBoxController::class, 'updateMessage']);
    Route::delete('/gift-box', [GiftBoxController::class, 'clear']);

    // Order routes (public - can be used by guests or authenticated users)
    Route::post('/orders', [App\Http\Controllers\OrderController::class, 'store']);
    Route::middleware('auth:sanctum')->get('/orders', [App\Http\Controllers\OrderController::class, 'index']);
    Route::middleware('auth:sanctum')->get('/orders/{id}', [App\Http\Controllers\OrderController::class, 'show']);
    Route::get('/orders/{id}/timeline', [App\Http\Controllers\OrderController::class, 'getTimeline']);

    // Order returns (customer)
    Route::middleware('auth:sanctum')->post('/returns', [App\Http\Controllers\OrderReturnController::class, 'store']);
    Route::middleware('auth:sanctum')->get('/returns/my-returns', [App\Http\Controllers\OrderReturnController::class, 'userReturns']);
    Route::middleware('auth:sanctum')->get('/returns/{id}', [App\Http\Controllers\OrderReturnController::class, 'show']);



    // Admin product routes (protected - requires authentication and admin role)
    Route::middleware(['auth:sanctum', 'tenant_admin'])->group(function () {
        Route::post('/admin/products', [ProductController::class, 'store']);
        Route::put('/admin/products/{id}', [ProductController::class, 'update']);
        Route::delete('/admin/products/{id}', [ProductController::class, 'destroy']);
    });

    Route::middleware(['auth:sanctum', 'tenant_admin'])->group(function () {
        Route::get('/admin/products', [ProductController::class, 'adminIndex']);
        Route::get('/admin/products/{id}', [ProductController::class, 'adminShow']);
        
        // Admin order routes
        Route::put('/admin/orders/{id}/status', [App\Http\Controllers\OrderController::class, 'updateStatus']);
        Route::post('/admin/orders/bulk-update', [App\Http\Controllers\OrderController::class, 'bulkUpdateStatus']);
        Route::post('/admin/orders/{id}/notify-delivery', [App\Http\Controllers\OrderController::class, 'notifyDelivery']);
        Route::post('/admin/orders/bulk-notify-delivery', [App\Http\Controllers\OrderController::class, 'bulkNotifyDelivery']);
        Route::post('/admin/orders/{id}/mark-delivered', [App\Http\Controllers\OrderController::class, 'markDelivered']);
        Route::get('/admin/orders/unassigned', [App\Http\Controllers\OrderController::class, 'getUnassignedOrders']);
        
        // Admin return routes
        Route::get('/admin/returns', [App\Http\Controllers\OrderReturnController::class, 'index']);
        Route::get('/admin/returns/{id}', [App\Http\Controllers\OrderReturnController::class, 'show']);
        Route::put('/admin/returns/{id}/status', [App\Http\Controllers\OrderReturnController::class, 'updateStatus']);
        
        // Admin customer routes
        Route::get('/admin/customers', [App\Http\Controllers\CustomerController::class, 'index']);
        Route::get('/admin/customers/statistics', [App\Http\Controllers\CustomerController::class, 'statistics']);
        Route::get('/admin/customers/{id}', [App\Http\Controllers\CustomerController::class, 'show']);
        
        // Admin category routes
     
        Route::get('/admin/analytics/dashboard', [App\Http\Controllers\Admin\AnalyticsController::class, 'dashboard']);
        Route::get('/admin/analytics/export', [App\Http\Controllers\Admin\AnalyticsController::class, 'export']);
        
      
        Route::get('/admin/delivery-personnel', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'index']);
        Route::post('/admin/delivery-personnel', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'store']);
        Route::get('/admin/delivery-personnel/{deliveryPerson}', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'show']);
        Route::put('/admin/delivery-personnel/{deliveryPerson}', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'update']);
        Route::delete('/admin/delivery-personnel/{deliveryPerson}', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'destroy']);
        Route::get('/admin/delivery-personnel/active/list', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'getActivePersonnel']);
        Route::post('/admin/delivery-personnel/{deliveryPerson}/assign-order', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'assignOrder']);
        Route::post('/admin/delivery-personnel/{deliveryPerson}/test-telegram', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'testTelegram']);
        Route::post('/admin/delivery-personnel/{deliveryPerson}/get-chat-id', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'getChatId']);
        Route::post('/admin/delivery-personnel/{deliveryPerson}/update-chat-id', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'updateChatId']);
        Route::get('/admin/delivery/stats', [App\Http\Controllers\Admin\DeliveryPersonnelController::class, 'getStats']);
        
        Route::get('/admin/delivery-notifications', [App\Http\Controllers\Admin\DeliveryNotificationController::class, 'index']);
        Route::post('/admin/delivery-notifications/send', [App\Http\Controllers\Admin\DeliveryNotificationController::class, 'sendNotification']);
        Route::post('/admin/delivery-notifications/respond', [App\Http\Controllers\Admin\DeliveryNotificationController::class, 'handleResponse']);
        Route::get('/admin/delivery-notifications/stats', [App\Http\Controllers\Admin\DeliveryNotificationController::class, 'getStats']);
        
        Route::get('/admin/promo-codes', [App\Http\Controllers\Admin\PromoCodeController::class, 'index']);
        Route::post('/admin/promo-codes', [App\Http\Controllers\Admin\PromoCodeController::class, 'store']);
        Route::get('/admin/promo-codes/{promoCode}', [App\Http\Controllers\Admin\PromoCodeController::class, 'show']);
        Route::put('/admin/promo-codes/{promoCode}', [App\Http\Controllers\Admin\PromoCodeController::class, 'update']);
        Route::delete('/admin/promo-codes/{promoCode}', [App\Http\Controllers\Admin\PromoCodeController::class, 'destroy']);
        Route::post('/admin/promo-codes/generate-code', [App\Http\Controllers\Admin\PromoCodeController::class, 'generateCode']);
        Route::get('/admin/promo-codes-stats', [App\Http\Controllers\Admin\PromoCodeController::class, 'getStats']);
        Route::post('/admin/promo-codes/{promoCode}/toggle-status', [App\Http\Controllers\Admin\PromoCodeController::class, 'toggleStatus']);
        
    
        Route::post('/admin/upload', [App\Http\Controllers\Admin\FileUploadController::class, 'upload']);
        Route::delete('/admin/upload', [App\Http\Controllers\Admin\FileUploadController::class, 'delete']);
        
   
        Route::get('/admin/carts/customer/{userId}', [App\Http\Controllers\Admin\CartController::class, 'getCustomerCart']);
        Route::get('/admin/carts/abandoned', [App\Http\Controllers\Admin\CartController::class, 'getAbandonedCarts']);
        Route::get('/admin/carts/stats', [App\Http\Controllers\Admin\CartController::class, 'getCartStats']);
        
        Route::get('/admin/customers', [App\Http\Controllers\Admin\CustomerController::class, 'index']);
        Route::get('/admin/customers/{id}', [App\Http\Controllers\Admin\CustomerController::class, 'show']);
        Route::get('/admin/customers/{id}/timeline', [App\Http\Controllers\Admin\CustomerController::class, 'getTimeline']);
        Route::get('/admin/customers/stats', [App\Http\Controllers\Admin\CustomerController::class, 'getStats']);
    });

    Route::middleware(['auth:sanctum', 'super_admin'])->group(function () {
        Route::get('/super-admin/dashboard', [TenantManagementController::class, 'dashboard']);
        Route::get('/super-admin/tenants', [TenantManagementController::class, 'index']);
        Route::get('/super-admin/tenants/{tenant}', [TenantManagementController::class, 'show']);
        Route::post('/super-admin/tenants', [TenantManagementController::class, 'store']);
        Route::put('/super-admin/tenants/{tenant}', [TenantManagementController::class, 'update']);
        Route::put('/super-admin/tenants/{tenant}/subscription', [TenantManagementController::class, 'updateSubscription']);
        Route::post('/super-admin/tenants/{tenant}/approve', [TenantManagementController::class, 'approveTenant']);
        Route::post('/super-admin/tenants/{tenant}/reject', [TenantManagementController::class, 'rejectTenant']);
        Route::delete('/super-admin/tenants/{tenant}', [TenantManagementController::class, 'destroy']);

        // Pricing tiers management
        Route::get('/super-admin/pricing-tiers', [\App\Http\Controllers\SuperAdmin\PricingTierController::class, 'index']);
        Route::post('/super-admin/pricing-tiers', [\App\Http\Controllers\SuperAdmin\PricingTierController::class, 'store']);
        Route::put('/super-admin/pricing-tiers/{pricingTier}', [\App\Http\Controllers\SuperAdmin\PricingTierController::class, 'update']);
        Route::delete('/super-admin/pricing-tiers/{pricingTier}', [\App\Http\Controllers\SuperAdmin\PricingTierController::class, 'destroy']);

        // Delivery management
        Route::get('/super-admin/delivery/dashboard', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'dashboard']);
        Route::get('/super-admin/delivery/personnel', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'index']);
        Route::post('/super-admin/delivery/personnel', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'store']);
        Route::get('/super-admin/delivery/personnel/{id}', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'show']);
        Route::put('/super-admin/delivery/personnel/{id}', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'update']);
        Route::delete('/super-admin/delivery/personnel/{id}', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'destroy']);
        Route::post('/super-admin/delivery/personnel/{id}/assign', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'assignOrder']);
        Route::post('/super-admin/delivery/personnel/{id}/bulk-assign', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'bulkAssignOrders']);
        Route::post('/super-admin/delivery/personnel/{id}/unassign', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'unassignOrder']);
        Route::get('/super-admin/delivery/unassigned-orders', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'getUnassignedOrders']);
        Route::get('/super-admin/delivery/performance', [\App\Http\Controllers\SuperAdmin\DeliveryManagementController::class, 'getPerformanceStats']);
        
        // Delivery zones
        Route::get('/super-admin/delivery/zones', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'index']);
        Route::post('/super-admin/delivery/zones', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'store']);
        Route::get('/super-admin/delivery/zones/{id}', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'show']);
        Route::put('/super-admin/delivery/zones/{id}', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'update']);
        Route::post('/super-admin/delivery/zones/bulk-update', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'bulkUpdateRates']);
        Route::post('/super-admin/delivery/zones/bulk-toggle', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'bulkToggle']);
        Route::post('/super-admin/delivery/zones/{id}/toggle', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'toggleActive']);
        Route::delete('/super-admin/delivery/zones/{id}', [\App\Http\Controllers\SuperAdmin\DeliveryZoneController::class, 'destroy']);

        // Super-admin: all products across all tenants
        Route::post('/super-admin/products', [ProductController::class, 'store']);
        Route::get('/super-admin/products', function (Request $request) {
            try {
                $perPage = $request->get('per_page', 20);
                $page    = $request->get('page', 1);

                $query = DB::table('products')
                    ->leftJoin('product_translations', function($join) {
                        $join->on('product_translations.product_id', '=', 'products.id')
                             ->where('product_translations.locale', '=', 'en');
                    })
                    ->leftJoin('tenants', 'tenants.id', '=', 'products.tenant_id')
                    ->leftJoin('subcategories', 'subcategories.id', '=', 'products.subcategory_id')
                    ->leftJoin('subcategory_translations', function($join) {
                        $join->on('subcategory_translations.subcategory_id', '=', 'subcategories.id')
                             ->where('subcategory_translations.locale', '=', 'en');
                    })
                    ->leftJoin('categories', 'categories.id', '=', 'subcategories.category_id')
                    ->leftJoin('category_translations', function($join) {
                        $join->on('category_translations.category_id', '=', 'categories.id')
                             ->where('category_translations.locale', '=', 'en');
                    })
                    ->select(
                        'products.id',
                        'products.slug',
                        'products.price',
                        'products.old_price',
                        'products.stock_quantity',
                        'products.status',
                        'products.image_url',
                        'products.brand',
                        'products.created_at',
                        'products.tenant_id',
                        'products.tag_id',
                        'product_translations.name',
                        'tenants.name as tenant_name',
                        'tenants.slug as tenant_slug',
                        'tenants.is_active as tenant_is_active',
                        'subcategories.id as subcategory_id',
                        'subcategory_translations.name as subcategory_name',
                        'categories.id as category_id',
                        'category_translations.name as category_name'
                    )
                    ->orderBy('products.created_at', 'desc');

                if ($request->filled('search')) {
                    $search = $request->search;
                    $query->where(function ($q) use ($search) {
                        $q->where('product_translations.name', 'like', "%{$search}%")
                          ->orWhere('products.slug', 'like', "%{$search}%");
                    });
                }

                if ($request->filled('tenant_id')) {
                    $query->where('products.tenant_id', $request->tenant_id);
                }

                if ($request->filled('status')) {
                    $query->where('products.status', $request->status);
                }

                if ($request->filled('tag_id')) {
                    $query->where('products.tag_id', $request->tag_id);
                }

                $products = $query->paginate($perPage, ['*'], 'page', $page);

                $formatted = $products->getCollection()->map(function ($product) {
                    return [
                        'id'             => $product->id,
                        'name'           => $product->name,
                        'slug'           => $product->slug,
                        'price'          => (float) $product->price,
                        'old_price'      => $product->old_price ? (float) $product->old_price : null,
                        'stock_quantity' => $product->stock_quantity,
                        'status'         => $product->status,
                        'image_url'      => $product->image_url ? url($product->image_url) : null,
                        'sku'            => $product->slug,
                        'brand'          => $product->brand,
                        'tag_id'         => $product->tag_id,
                        'created_at'     => $product->created_at,
                        'tenant'         => $product->tenant_id ? [
                            'id'        => $product->tenant_id,
                            'name'      => $product->tenant_name,
                            'slug'      => $product->tenant_slug,
                            'is_active' => (bool) $product->tenant_is_active,
                        ] : null,
                        'subcategory'    => $product->subcategory_id ? [
                            'id'   => $product->subcategory_id,
                            'name' => $product->subcategory_name,
                            'category' => $product->category_id ? [
                                'id'   => $product->category_id,
                                'name' => $product->category_name,
                            ] : null,
                        ] : null,
                    ];
                });

                return response()->json([
                    'data'         => $formatted,
                    'current_page' => $products->currentPage(),
                    'last_page'    => $products->lastPage(),
                    'per_page'     => $products->perPage(),
                    'total'        => $products->total(),
                    'from'         => $products->firstItem(),
                    'to'           => $products->lastItem(),
                ]);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        });

        // Get single product for editing
        Route::get('/super-admin/products/{id}', function ($id) {
            try {
                $product = DB::table('products')
                    ->leftJoin('product_translations', function($join) {
                        $join->on('product_translations.product_id', '=', 'products.id')
                             ->where('product_translations.locale', '=', 'en');
                    })
                    ->leftJoin('tenants', 'tenants.id', '=', 'products.tenant_id')
                    ->leftJoin('subcategories', 'subcategories.id', '=', 'products.subcategory_id')
                    ->leftJoin('subcategory_translations', function($join) {
                        $join->on('subcategory_translations.subcategory_id', '=', 'subcategories.id')
                             ->where('subcategory_translations.locale', '=', 'en');
                    })
                    ->leftJoin('categories', 'categories.id', '=', 'subcategories.category_id')
                    ->leftJoin('category_translations', function($join) {
                        $join->on('category_translations.category_id', '=', 'categories.id')
                             ->where('category_translations.locale', '=', 'en');
                    })
                    ->where('products.id', $id)
                    ->select(
                        'products.id',
                        'products.slug',
                        'products.price',
                        'products.old_price',
                        'products.stock_quantity',
                        'products.status',
                        'products.image_url',
                        'products.brand',
                        'products.created_at',
                        'products.tenant_id',
                        'products.tag_id',
                        'product_translations.name',
                        'tenants.name as tenant_name',
                        'tenants.slug as tenant_slug',
                        'tenants.is_active as tenant_is_active',
                        'subcategories.id as subcategory_id',
                        'subcategory_translations.name as subcategory_name',
                        'categories.id as category_id',
                        'category_translations.name as category_name'
                    )
                    ->first();

                if (!$product) {
                    return response()->json(['error' => 'Product not found'], 404);
                }

                return response()->json([
                    'id'             => $product->id,
                    'name'           => $product->name,
                    'slug'           => $product->slug,
                    'price'          => (float) $product->price,
                    'old_price'      => $product->old_price ? (float) $product->old_price : null,
                    'stock_quantity' => $product->stock_quantity,
                    'status'         => $product->status,
                    'image_url'      => $product->image_url ? url($product->image_url) : null,
                    'brand'          => $product->brand,
                    'tag_id'         => $product->tag_id,
                    'created_at'     => $product->created_at,
                    'tenant'         => $product->tenant_id ? [
                        'id'        => $product->tenant_id,
                        'name'      => $product->tenant_name,
                        'slug'      => $product->tenant_slug,
                        'is_active' => (bool) $product->tenant_is_active,
                    ] : null,
                    'subcategory'    => $product->subcategory_id ? [
                        'id'   => $product->subcategory_id,
                        'name' => $product->subcategory_name,
                        'category' => $product->category_id ? [
                            'id'   => $product->category_id,
                            'name' => $product->category_name,
                        ] : null,
                    ] : null,
                ]);
            } catch (\Exception $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
        });

        // Bulk assign tags to products
        Route::post('/super-admin/products/bulk-assign-tags', function (Request $request) {
            $validated = $request->validate([
                'product_ids' => 'required|array',
                'product_ids.*' => 'exists:products,id',
                'tag_id' => 'nullable|exists:tags,id',
            ]);

            DB::table('products')
                ->whereIn('id', $validated['product_ids'])
                ->update(['tag_id' => $validated['tag_id']]);

            return response()->json([
                'success' => true,
                'message' => 'Tags assigned successfully',
            ]);
        });

        // Update single product tenant/tag
        // Update single product tag (super admin can only edit tags)
        Route::put('/super-admin/products/{id}', function (Request $request, $id) {
            $validated = $request->validate([
                'tag_id' => 'nullable|exists:tags,id',
            ]);

            DB::table('products')
                ->where('id', $id)
                ->update([
                    'tag_id' => $validated['tag_id'],
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Product tag updated successfully',
            ]);
        });

        Route::get('/admin/categories', [App\Http\Controllers\Admin\CategoryController::class, 'index']);
        Route::get('/admin/subcategories', [App\Http\Controllers\Admin\SubcategoryController::class, 'index']);
        Route::get('/admin/categories/{id}', [App\Http\Controllers\Admin\CategoryController::class, 'show']);
        Route::post('/admin/categories', [App\Http\Controllers\Admin\CategoryController::class, 'store']);
        Route::put('/admin/categories/{id}', [App\Http\Controllers\Admin\CategoryController::class, 'update']);
        Route::delete('/admin/categories/{id}', [App\Http\Controllers\Admin\CategoryController::class, 'destroy']);
       
        Route::get('/admin/subcategories', [App\Http\Controllers\Admin\SubcategoryController::class, 'index']);
        Route::get('/admin/subcategories/{id}', [App\Http\Controllers\Admin\SubcategoryController::class, 'show']);
        Route::post('/admin/subcategories', [App\Http\Controllers\Admin\SubcategoryController::class, 'store']);
        Route::put('/admin/subcategories/{id}', [App\Http\Controllers\Admin\SubcategoryController::class, 'update']);
        Route::delete('/admin/subcategories/{id}', [App\Http\Controllers\Admin\SubcategoryController::class, 'destroy']);
        Route::post('/admin/subcategories/{id}/toggle-featured', [App\Http\Controllers\Admin\SubcategoryController::class, 'toggleFeatured']);
             Route::get('/admin/tags', [App\Http\Controllers\Admin\TagController::class, 'index']);
        Route::post('/admin/tags', [App\Http\Controllers\Admin\TagController::class, 'store']);
        Route::get('/admin/tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'show']);
        Route::put('/admin/tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'update']);
        Route::delete('/admin/tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'destroy']);
        Route::get('/admin/tags/for-products/list', [App\Http\Controllers\Admin\TagController::class, 'forProducts']);
        Route::post('/admin/tags/bulk-update-status', [App\Http\Controllers\Admin\TagController::class, 'bulkUpdateStatus']);
        
        Route::get('/admin/platform-settings', [App\Http\Controllers\Admin\PlatformSettingController::class, 'index']);
        Route::get('/admin/platform-settings/group/{group}', [App\Http\Controllers\Admin\PlatformSettingController::class, 'getByGroup']);
        Route::put('/admin/platform-settings/batch', [App\Http\Controllers\Admin\PlatformSettingController::class, 'updateBatch']);
        Route::put('/admin/platform-settings/{key}', [App\Http\Controllers\Admin\PlatformSettingController::class, 'update']);
             Route::get('/admin/banners', [App\Http\Controllers\Admin\BannerController::class, 'index']);
        Route::post('/admin/banners', [App\Http\Controllers\Admin\BannerController::class, 'store']);
        Route::get('/admin/banners/{id}', [App\Http\Controllers\Admin\BannerController::class, 'show']);
        Route::put('/admin/banners/{id}', [App\Http\Controllers\Admin\BannerController::class, 'update']);
        Route::delete('/admin/banners/{id}', [App\Http\Controllers\Admin\BannerController::class, 'destroy']);
        Route::post('/admin/banners/{id}/toggle-status', [App\Http\Controllers\Admin\BannerController::class, 'toggleStatus']);
        Route::post('/admin/banners/update-sort-order', [App\Http\Controllers\Admin\BannerController::class, 'updateSortOrder']);
        
        Route::get('/admin/home-sections', [App\Http\Controllers\Admin\HomeSectionController::class, 'index']);
        Route::post('/admin/home-sections', [App\Http\Controllers\Admin\HomeSectionController::class, 'store']);
        Route::get('/admin/home-sections/{id}', [App\Http\Controllers\Admin\HomeSectionController::class, 'show']);
        Route::put('/admin/home-sections/{id}', [App\Http\Controllers\Admin\HomeSectionController::class, 'update']);
        Route::delete('/admin/home-sections/{id}', [App\Http\Controllers\Admin\HomeSectionController::class, 'destroy']);
        Route::post('/admin/home-sections/{id}/toggle-status', [App\Http\Controllers\Admin\HomeSectionController::class, 'toggleStatus']);
        Route::post('/admin/home-sections/update-sort-order', [App\Http\Controllers\Admin\HomeSectionController::class, 'updateSortOrder']);
          Route::get('/admin/settings', [App\Http\Controllers\Admin\SettingsController::class, 'index']);
        Route::get('/admin/settings/{group}', [App\Http\Controllers\Admin\SettingsController::class, 'show']);
        Route::put('/admin/settings/{group}', [App\Http\Controllers\Admin\SettingsController::class, 'update']);
        Route::post('/admin/settings/password', [App\Http\Controllers\Admin\SettingsController::class, 'updatePassword']);
        
    });

    // Public tag routes (no authentication needed)
    Route::get('/tags/featured', function () {
        try {
            $tags = App\Models\Tag::active()
                ->featured()
                ->ordered()
                ->get();

            return response()->json([
                'success' => true,
                'data' => $tags
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching featured tags: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    Route::get('/tags', function () {
        try {
            $tags = App\Models\Tag::active()
                ->ordered()
                ->get();

            return response()->json([
                'success' => true,
                'data' => $tags
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching tags: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    Route::get('/tags/type/{type}', function ($type) {
        try {
            $tags = App\Models\Tag::active()
                ->ofType($type)
                ->ordered()
                ->get();

            return response()->json([
                'success' => true,
                'data' => $tags
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching tags by type: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    Route::get('/tags/{id}', function ($id) {
        try {
            $tag = App\Models\Tag::active()->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $tag
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Tag not found',
                'data' => null
            ], 404);
        }
    });

    // Promo code routes (public - for checkout)
    Route::post('/promo-codes/validate', [App\Http\Controllers\PromoCodeController::class, 'validateCode']);
    Route::post('/promo-codes/auto-apply', [App\Http\Controllers\PromoCodeController::class, 'getAutoApply']);
    Route::post('/promo-codes/remove', [App\Http\Controllers\PromoCodeController::class, 'remove']);

    // Telegram webhook (public route - no authentication needed)
    Route::post('/telegram/webhook', [App\Http\Controllers\TelegramWebhookController::class, 'handle']);

    // Public platform settings (for frontend theming)
    Route::get('/platform-settings', [App\Http\Controllers\Admin\PlatformSettingController::class, 'getPublicSettings']);

    // Public banner routes
    Route::get('/banners', [App\Http\Controllers\BannerController::class, 'index']);
    Route::get('/banners/type/{type}', [App\Http\Controllers\BannerController::class, 'getByType']);
    Route::get('/banners/country/{countryCode}', function ($countryCode) {
        try {
            $country = App\Models\Country::where('code', strtoupper($countryCode))
                ->where('is_active', true)
                ->first();

            if (!$country) {
                return response()->json([
                    'success' => false,
                    'message' => 'Country not found',
                    'data' => []
                ], 404);
            }

            $banners = App\Models\Banner::where('is_active', true)
                ->where(function($query) use ($country) {
                    $query->whereNull('country_id')
                          ->orWhere('country_id', $country->id);
                })
                ->orderBy('sort_order', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $banners
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching banners: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });

    // Public home sections routes
    Route::get('/home-sections', [App\Http\Controllers\HomeSectionController::class, 'index']);
    Route::get('/home-sections/country/{countryCode}', function ($countryCode) {
        try {
            $country = App\Models\Country::where('code', strtoupper($countryCode))
                ->where('is_active', true)
                ->first();

            if (!$country) {
                return response()->json([
                    'success' => false,
                    'message' => 'Country not found',
                    'data' => []
                ], 404);
            }

            $sections = App\Models\HomeSection::where('is_active', true)
                ->where(function($query) use ($country) {
                    $query->whereNull('country_id')
                          ->orWhere('country_id', $country->id);
                })
                ->orderBy('sort_order', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $sections
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching home sections: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    });




    // Product ratings routes (public - read only)
    Route::get('/products/{productId}/ratings', [App\Http\Controllers\ProductRatingController::class, 'index']);
    Route::post('/products/{productId}/ratings/helpful/{ratingId}', [App\Http\Controllers\ProductRatingController::class, 'markHelpful']);

    // Product ratings routes (protected - authenticated users)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/products/{productId}/ratings', [App\Http\Controllers\ProductRatingController::class, 'store']);
        Route::put('/ratings/{ratingId}', [App\Http\Controllers\ProductRatingController::class, 'update']);
        Route::delete('/ratings/{ratingId}', [App\Http\Controllers\ProductRatingController::class, 'destroy']);
    });

    // Public Tenant/Store routes
Route::get('/tenants', [App\Http\Controllers\TenantController::class, 'index']); // Handles ?featured=1
Route::get('/tenants/{idOrSlug}', [App\Http\Controllers\TenantController::class, 'show']);
Route::get('/tenants/{tenant}/products', [App\Http\Controllers\TenantController::class, 'products']);

// Public delivery zones (for checkout)
Route::get('/delivery/zones', function () {
    try {
        $zones = App\Models\DeliveryZone::active()
            ->byCountry('Egypt')
            ->ordered()
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $zones
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error fetching delivery zones: ' . $e->getMessage()
        ], 500);
    }
});

// Home Page CMS API
Route::get('/home-page', [App\Http\Controllers\HomePageController::class, 'index']);
Route::get('/home-page/section/{name}', [App\Http\Controllers\HomePageController::class, 'getSection']);
Route::get('/home-page/type/{type}', [App\Http\Controllers\HomePageController::class, 'getSectionsByType']);


// Delivery Person Routes (requires authentication with delivery_man role)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/delivery-person/dashboard', [App\Http\Controllers\DeliveryPersonController::class, 'dashboard']);
    Route::get('/delivery-person/my-orders', [App\Http\Controllers\DeliveryPersonController::class, 'myOrders']);
    Route::put('/delivery-person/orders/{orderId}/status', [App\Http\Controllers\DeliveryPersonController::class, 'updateOrderStatus']);
});

// Super Admin - Assign orders to delivery personnel
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/admin/orders/{orderId}/assign-delivery-person', [App\Http\Controllers\OrderController::class, 'assignToDeliveryPerson']);
    Route::post('/admin/orders/{orderId}/unassign-delivery-person', [App\Http\Controllers\OrderController::class, 'unassignFromDeliveryPerson']);
});
