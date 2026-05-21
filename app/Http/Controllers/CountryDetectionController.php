<?php

namespace App\Http\Controllers;

use App\Models\Country;
use Illuminate\Http\Request;

class CountryDetectionController extends Controller
{
    /**
     * Detect user's country from IP address and return country settings
     */
    public function detectCountry(Request $request)
    {
        try {
            // Get client IP address
            $ip = $this->getClientIp($request);
            
            // For development, allow override via query parameter
            if ($request->has('country_code')) {
                $countryCode = strtoupper($request->query('country_code'));
                $country = Country::where('code', $countryCode)->where('is_active', true)->first();
                
                if (!$country) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Country not found',
                    ], 404);
                }
                
                return response()->json([
                    'success' => true,
                    'data' => $this->formatCountryData($country),
                ]);
            }
            
            // Try to detect country from IP using a free GeoIP service
            $country = $this->detectCountryFromIp($ip);
            
            if (!$country) {
                // Default to a fallback country or return error
                return response()->json([
                    'success' => false,
                    'message' => 'Could not detect country',
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $this->formatCountryData($country),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error detecting country', [
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error detecting country',
            ], 500);
        }
    }
    
    /**
     * Get client IP address
     */
    private function getClientIp(Request $request): string
    {
        // Check for IP from shared internet
        if (!empty($request->server('HTTP_CLIENT_IP'))) {
            $ip = $request->server('HTTP_CLIENT_IP');
        }
        // Check for IP passed from proxy
        elseif (!empty($request->server('HTTP_X_FORWARDED_FOR'))) {
            $ip = $request->server('HTTP_X_FORWARDED_FOR');
        }
        // Check for remote address
        else {
            $ip = $request->server('REMOTE_ADDR');
        }
        
        // Handle multiple IPs (take the first one)
        if (strpos($ip, ',') !== false) {
            $ips = explode(',', $ip);
            $ip = trim($ips[0]);
        }
        
        return $ip;
    }
    
    /**
     * Detect country from IP address using GeoIP database or API
     */
    private function detectCountryFromIp(string $ip): ?Country
    {
        try {
            // Try multiple GeoIP services first (even for localhost, in case it's behind a proxy)
            $countryCode = $this->tryGeoIpService($ip);
            
            if ($countryCode) {
                // Find country in database
                $country = Country::where('code', strtoupper($countryCode))
                    ->where('is_active', true)
                    ->first();
                
                if ($country) {
                    return $country;
                }
            }
            
            // If GeoIP fails and it's a private IP, return default (Saudi Arabia) for development
            if ($this->isPrivateIp($ip)) {
                return Country::where('code', 'SA')
                    ->where('is_active', true)
                    ->first();
            }
            
            return null;
        } catch (\Exception $e) {
            \Log::error('Error detecting country from IP', [
                'ip' => $ip,
                'error' => $e->getMessage(),
            ]);
            
            return null;
        }
    }

    /**
     * Check if IP is private/localhost
     */
    private function isPrivateIp(string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', 'localhost', '::1']) || 
               filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * Try multiple GeoIP services
     */
    private function tryGeoIpService(string $ip): ?string
    {
        // For testing: allow manual override via environment variable
        if (env('GEOIP_OVERRIDE_COUNTRY')) {
            return env('GEOIP_OVERRIDE_COUNTRY');
        }

        // Try ipapi.co (most reliable)
        try {
            $response = @file_get_contents("https://ipapi.co/{$ip}/json/");
            if ($response !== false) {
                $data = json_decode($response, true);
                if (isset($data['country_code'])) {
                    \Log::info('Country detected via ipapi.co', ['ip' => $ip, 'country' => $data['country_code']]);
                    return $data['country_code'];
                }
            }
        } catch (\Exception $e) {
            \Log::warning('ipapi.co failed', ['error' => $e->getMessage()]);
        }

        // Try ip-api.com
        try {
            $response = @file_get_contents("http://ip-api.com/json/{$ip}?fields=countryCode");
            if ($response !== false) {
                $data = json_decode($response, true);
                if (isset($data['countryCode'])) {
                    \Log::info('Country detected via ip-api.com', ['ip' => $ip, 'country' => $data['countryCode']]);
                    return $data['countryCode'];
                }
            }
        } catch (\Exception $e) {
            \Log::warning('ip-api.com failed', ['error' => $e->getMessage()]);
        }

        // Try geoip.nekudo.com
        try {
            $response = @file_get_contents("https://geoip.nekudo.com/api/json/{$ip}");
            if ($response !== false) {
                $data = json_decode($response, true);
                if (isset($data['country']['code'])) {
                    \Log::info('Country detected via geoip.nekudo.com', ['ip' => $ip, 'country' => $data['country']['code']]);
                    return $data['country']['code'];
                }
            }
        } catch (\Exception $e) {
            \Log::warning('geoip.nekudo.com failed', ['error' => $e->getMessage()]);
        }

        return null;
    }
    
    /**
     * Format country data for response
     */
    private function formatCountryData(Country $country): array
    {
        return [
            'id' => $country->id,
            'code' => $country->code,
            'name_en' => $country->name_en,
            'name_ar' => $country->name_ar,
            'flag_url' => $country->flag_url,
            'phone_code' => $country->phone_code,
            'currency_id' => $country->currency_id,
            'is_active' => $country->is_active,
        ];
    }
}
