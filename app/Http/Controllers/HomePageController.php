<?php

namespace App\Http\Controllers;

use App\Services\HomePageService;
use Illuminate\Http\Request;

class HomePageController extends Controller
{
    protected $homePageService;

    public function __construct(HomePageService $homePageService)
    {
        $this->homePageService = $homePageService;
    }

    /**
     * Get complete home page layout with all sections and data
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $countryId = $request->query('country_id');
            
            $sections = $this->homePageService->getHomePage($countryId);

            return response()->json([
                'success' => true,
                'data' => $sections,
                'meta' => [
                    'total_sections' => count($sections),
                    'country_id' => $countryId,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch home page data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific section by name
     * 
     * @param string $name
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSection($name)
    {
        try {
            $section = $this->homePageService->getSectionByName($name);

            if (!$section) {
                return response()->json([
                    'success' => false,
                    'message' => 'Section not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $section
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch section',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get sections by type
     * 
     * @param string $type
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSectionsByType($type)
    {
        try {
            $sections = $this->homePageService->getSectionsByType($type);

            return response()->json([
                'success' => true,
                'data' => $sections,
                'meta' => [
                    'type' => $type,
                    'count' => count($sections)
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch sections',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
