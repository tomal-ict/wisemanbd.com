<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\RedxService;
use Illuminate\Http\Request;

class RedxController extends Controller
{
    /** @var RedxService */
    protected $redxService;

    public function __construct(RedxService $redxService)
    {
        $this->redxService = $redxService;
    }

    public function configuration()
    {
        $this->redxService->ensureOrderColumns();
        $stores = $this->redxService->isConfigured() ? ($this->redxService->getPickupStores()['stores'] ?? []) : [];
        return view('backend.setup_configurations.redx_configuration', compact('stores'));
    }

    public function sendToRedx(Request $request)
    {
        $order = Order::findOrFail($request->order_id);

        if (!$this->redxService->isActivated()) {
            $msg = 'RedX Courier is not activated. Enable it in RedX Configuration.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->withErrors($msg);
        }

        if (!$this->redxService->isConfigured()) {
            $msg = 'RedX API Access Token is missing. Configure it in RedX Configuration.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->withErrors($msg);
        }

        $options = array_filter([
            'pickup_store_id'  => $request->pickup_store_id,
            'delivery_area_id' => $request->delivery_area_id,
            'delivery_area'    => $request->delivery_area,
            'parcel_weight'    => $request->parcel_weight,
            'instruction'      => $request->instruction,
            'customer_name'    => $request->customer_name,
            'customer_address' => $request->customer_address,
        ], function ($v) {
            return !is_null($v) && $v !== '';
        });

        $result = $this->redxService->createParcel($order, $options);

        if ($result['success']) {
            if ($request->ajax()) {
                return response()->json($result);
            }
            flash($result['message'])->success();
            return back();
        }

        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }
        flash($result['message'])->error();
        return back();
    }

    public function track(Request $request)
    {
        $trackingId = trim((string) $request->tracking_id);
        if ($trackingId === '') {
            return response()->json(['success' => false, 'message' => 'Tracking ID is required.'], 400);
        }
        return response()->json($this->redxService->trackParcel($trackingId));
    }

    public function getAreas(Request $request)
    {
        $areas = $this->redxService->getAreas($request->input('district_name'));
        return response()->json(['success' => true, 'areas' => $areas]);
    }

    public function getStores(Request $request)
    {
        return response()->json($this->redxService->getPickupStores($request->input('token')));
    }
}
