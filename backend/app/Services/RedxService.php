<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Order;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class RedxService
{
    protected $accessToken;
    protected $sandbox;
    protected $baseUrl;
    protected $pickupStoreId;
    protected $defaultWeight;

    public function __construct()
    {
        $this->accessToken   = trim((string) BusinessSetting::where('type', 'redx_access_token')->value('value'));
        $this->sandbox       = (bool) BusinessSetting::where('type', 'redx_sandbox')->value('value');
        $this->pickupStoreId = BusinessSetting::where('type', 'redx_pickup_store_id')->value('value');
        $this->defaultWeight = (int) (BusinessSetting::where('type', 'redx_default_weight')->value('value') ?: 500);

        $this->baseUrl = $this->sandbox
            ? 'https://sandbox.redx.com.bd/v1.0.0-beta'
            : 'https://openapi.redx.com.bd/v1.0.0-beta';
    }

    public function isActivated(): bool
    {
        return (bool) BusinessSetting::where('type', 'redx_courier_activation')->value('value');
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    public function isConfigured(): bool
    {
        return !empty($this->accessToken);
    }

    public function ensureOrderColumns(): void
    {
        if (!Schema::hasColumn('orders', 'redx_tracking_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('redx_tracking_id', 100)->nullable()->after('tracking_code');
                $table->string('redx_parcel_status', 100)->nullable()->after('redx_tracking_id');
                $table->decimal('redx_delivery_charge', 10, 2)->nullable()->after('redx_parcel_status');
            });
        }
    }

    protected function client(?string $tokenOverride = null)
    {
        $token = trim((string) ($tokenOverride ?: $this->accessToken));
        $token = preg_replace('/^Bearer\s+/i', '', $token);

        return Http::timeout($this->sandbox ? 25 : 12)
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'API-ACCESS-TOKEN' => 'Bearer ' . $token,
            ]);
    }

    /**
     * Fetch merchant pickup stores from RedX API.
     */
    public function getPickupStores(?string $tokenOverride = null): array
    {
        $token = trim((string) ($tokenOverride ?: $this->accessToken));
        if ($token === '') {
            return ['success' => false, 'message' => 'RedX API Access Token is required.', 'stores' => []];
        }

        foreach (['/pickup/stores', '/pickup-stores'] as $endpoint) {
            try {
                $response = $this->client($token)->get($this->baseUrl . $endpoint);
                if ($response->successful()) {
                    $json = $response->json();
                    $stores = $json['pickup_stores'] ?? $json['data'] ?? $json['stores'] ?? [];
                    if (is_array($stores)) {
                        return ['success' => true, 'stores' => $stores];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('RedX getPickupStores error', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
            }
        }

        return ['success' => false, 'message' => 'Unable to fetch RedX pickup stores. Please verify your API Access Token.', 'stores' => []];
    }

    /**
     * Fetch RedX delivery coverage areas (cached 6 hours).
     */
    public function getAreas(?string $districtName = null): array
    {
        if (!$this->isConfigured()) {
            return [];
        }

        $cacheKey = 'redx_areas_' . ($this->sandbox ? 'sb' : 'live') . '_' . md5((string) $districtName);

        return Cache::remember($cacheKey, 21600, function () use ($districtName) {
            try {
                $query = [];
                if (!empty($districtName)) {
                    $query['district_name'] = $districtName;
                }
                $response = $this->client()->get($this->baseUrl . '/areas', $query);
                if ($response->successful()) {
                    $json = $response->json();
                    return $json['areas'] ?? $json['data'] ?? [];
                }
            } catch (\Throwable $e) {
                Log::warning('RedX getAreas failed', ['error' => $e->getMessage()]);
            }
            return [];
        });
    }

    /**
     * Best-effort area match from order shipping address when explicit area_id is not supplied.
     */
    public function resolveArea(Order $order, ?int $explicitAreaId = null): ?array
    {
        $areas = $this->getAreas();
        if (empty($areas)) {
            return $explicitAreaId ? ['id' => $explicitAreaId, 'name' => 'Selected Area'] : null;
        }

        if ($explicitAreaId) {
            foreach ($areas as $a) {
                if ((int) ($a['id'] ?? 0) === $explicitAreaId) {
                    return $a;
                }
            }
            return ['id' => $explicitAreaId, 'name' => 'Area #' . $explicitAreaId];
        }

        $ship = parse_shipping_address($order->shipping_address);
        $districtAliases = district_search_aliases($ship['district']);
        $addressText = strtolower(trim($ship['address'] . ' ' . $ship['delivery_area']));

        if (!empty($districtAliases)) {
            $districtAreas = array_values(array_filter($areas, function ($a) use ($districtAliases) {
                $dist = strtolower(trim((string) ($a['district_name'] ?? '')));
                if ($dist === '') {
                    return false;
                }
                foreach ($districtAliases as $alias) {
                    if ($dist === $alias || strpos($dist, $alias) !== false || strpos($alias, $dist) !== false) {
                        return true;
                    }
                }
                return false;
            }));

            if (!empty($districtAreas)) {
                foreach ($districtAreas as $a) {
                    $name = strtolower(trim((string) ($a['name'] ?? '')));
                    if ($name !== '' && strpos($addressText, $name) !== false) {
                        return $a;
                    }
                }
                return $districtAreas[0];
            }
        }

        $haystack = strtolower(trim($ship['address'] . ' ' . $ship['delivery_area'] . ' ' . $ship['district']));

        foreach ($areas as $a) {
            $name = strtolower(trim((string) ($a['name'] ?? '')));
            if ($name !== '' && strpos($haystack, $name) !== false) {
                return $a;
            }
        }

        foreach ($areas as $a) {
            $dist = strtolower(trim((string) ($a['district_name'] ?? '')));
            if ($dist !== '' && strpos($haystack, $dist) !== false) {
                return $a;
            }
        }

        return $areas[0] ?? null;
    }

    /**
     * Create a parcel in RedX Courier.
     */
    public function createParcel(Order $order, array $options = []): array
    {
        $this->ensureOrderColumns();

        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'RedX API Access Token is not configured.'];
        }

        $ship = parse_shipping_address($order->shipping_address);
        $phoneRaw = preg_replace('/[^0-9]/', '', $ship['phone']);
        if (strpos($phoneRaw, '880') === 0) {
            $phoneRaw = '0' . substr($phoneRaw, 3);
        } elseif (strlen($phoneRaw) === 10 && strpos($phoneRaw, '1') === 0) {
            $phoneRaw = '0' . $phoneRaw;
        }

        $explicitAreaId = !empty($options['delivery_area_id']) ? (int) $options['delivery_area_id'] : null;
        $area = $this->resolveArea($order, $explicitAreaId);
        if (!$area || empty($area['id'])) {
            return ['success' => false, 'message' => 'Could not determine RedX delivery area. Please select an area manually.'];
        }

        $codAmount = $order->payment_status === 'paid' ? 0 : (int) round((float) $order->grand_total);
        $weight    = max(100, (int) ($options['parcel_weight'] ?? $this->defaultWeight ?: 500));
        $customerName = trim((string) ($options['customer_name'] ?? ($ship['name'] !== '' ? $ship['name'] : 'Customer')));
        $customerAddress = trim((string) ($options['customer_address'] ?? format_courier_address($order->shipping_address)));

        $payload = [
            'customer_name'          => $customerName,
            'customer_phone'         => $phoneRaw,
            'delivery_area'          => $area['name'] ?? ($options['delivery_area'] ?? 'Dhaka'),
            'delivery_area_id'       => (int) $area['id'],
            'customer_address'       => $customerAddress,
            'merchant_invoice_id'    => (string) $order->code,
            'cash_collection_amount' => $codAmount,
            'parcel_weight'          => $weight,
            'instruction'            => trim((string) ($options['instruction'] ?? ('Order #' . $order->code))),
            'value'                  => (int) round((float) $order->grand_total),
        ];

        $storeId = $options['pickup_store_id'] ?? $this->pickupStoreId;
        if (!empty($storeId)) {
            $payload['pickup_store_id'] = (int) $storeId;
        }

        try {
            $response = $this->client()->post($this->baseUrl . '/parcel', $payload);
            $data = $response->json() ?: [];

            if ($response->successful() && !empty($data['tracking_id'])) {
                $trackingId = (string) $data['tracking_id'];
                $order->redx_tracking_id   = $trackingId;
                $order->redx_parcel_status = $data['status'] ?? 'Sent to RedX';
                if (empty($order->tracking_code)) {
                    $order->tracking_code = $trackingId;
                }
                $order->save();

                return [
                    'success'     => true,
                    'message'     => 'Order #' . $order->code . ' dispatched to RedX! Tracking ID: ' . $trackingId,
                    'tracking_id' => $trackingId,
                    'data'        => $data,
                ];
            }

            $errMsg = $data['message'] ?? $data['error'] ?? ('RedX API returned HTTP ' . $response->status());
            if (!empty($data['validation_errors']) && is_array($data['validation_errors'])) {
                $errMsg .= ' (' . json_encode($data['validation_errors']) . ')';
            }
            Log::error('RedX createParcel failed', ['order_id' => $order->id, 'response' => $data]);
            return ['success' => false, 'message' => $errMsg];
        } catch (\Throwable $e) {
            Log::error('RedX createParcel exception', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'RedX API error: ' . $e->getMessage()];
        }
    }

    /**
     * Track parcel info & history from RedX API.
     */
    public function trackParcel(string $trackingId): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'RedX API Access Token is not configured.'];
        }

        try {
            $encoded  = urlencode($trackingId);
            $infoRes  = $this->client()->get($this->baseUrl . '/parcel/info/' . $encoded);
            $trackRes = $this->client()->get($this->baseUrl . '/parcel/track/' . $encoded);

            $info  = $infoRes->successful() ? ($infoRes->json()['parcel'] ?? $infoRes->json()) : null;
            $track = $trackRes->successful() ? ($trackRes->json()['tracking'] ?? $trackRes->json()) : [];

            if ($info || !empty($track)) {
                $status = $info['status'] ?? ($track[0]['message_en'] ?? 'In Transit');
                Order::where('redx_tracking_id', $trackingId)->update(['redx_parcel_status' => (string) $status]);

                return [
                    'success'  => true,
                    'status'   => $status,
                    'parcel'   => $info,
                    'tracking' => $track,
                ];
            }

            return ['success' => false, 'message' => 'Unable to retrieve tracking details from RedX.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'RedX tracking error: ' . $e->getMessage()];
        }
    }
}
