<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\MerchantBlockedIp;

class MerchantBlockedIpController extends Controller
{
    public function index($merchantId)
    {
        $blockedIps = MerchantBlockedIp::where('merchant_id', $merchantId)->get();

        return response()->json([
            'status' => 'success',
            'data' => $blockedIps,
        ]);
    }

    public function store(Request $request, $merchantId)
    {
        $request->validate([
            'ip_address' => 'required|string',
            'reason' => 'nullable|string',
        ]);

        $blockedIp = MerchantBlockedIp::firstOrCreate(
            ['merchant_id' => $merchantId, 'ip_address' => $request->ip_address],
            ['reason' => $request->reason]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'IP address blocked successfully',
            'data' => $blockedIp,
        ]);
    }

    public function destroy($merchantId, $ipAddress)
    {
        MerchantBlockedIp::where('merchant_id', $merchantId)
            ->where('ip_address', $ipAddress)
            ->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'IP address unblocked successfully',
        ]);
    }

    private function formatRecord(MerchantBlockedIp $record): array
    {
        return [
            'id'          => $record->id,
            'merchant_id' => $record->merchant_id,
            'ipv4'        => $record->ip_address,
            'ip_address'  => $record->ip_address,
            'reason'      => $record->reason,
            'created_at'  => $record->created_at,
            'updated_at'  => $record->updated_at,
        ];
    }

    /**
     * Save an IPv4 address against a merchant_id in merchant_blocked_ips.
     */
    public function storeIpv4(Request $request)
    {
        $payload = [
            'merchant_id' => $request->input('merchant_id') ?? $request->input('merchantId') ?? $request->header('X-Merchant-ID'),
            'ipv4'        => $request->input('ipv4') ?? $request->input('ip_address'),
            'reason'      => $request->input('reason'),
        ];

        $validator = Validator::make($payload, [
            'merchant_id' => 'required|string',
            'ipv4'        => 'required|ipv4',
            'reason'      => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $record = MerchantBlockedIp::firstOrCreate(
            [
                'merchant_id' => $payload['merchant_id'],
                'ip_address'  => $payload['ipv4'],
            ],
            [
                'reason' => $payload['reason'],
            ]
        );

        if (!$record->wasRecentlyCreated && $request->filled('reason')) {
            $record->reason = $payload['reason'];
            $record->save();
        }

        return response()->json([
            'status'  => true,
            'message' => $record->wasRecentlyCreated
                ? 'IPv4 address saved successfully'
                : 'IPv4 address already exists for this merchant',
            'data'    => $this->formatRecord($record),
        ], $record->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Retrieve all IPv4 addresses for a merchant_id, or a single record when ipv4 query param is provided.
     */
    public function getIpv4(Request $request)
    {
        $payload = [
            'merchant_id' => $request->query('merchant_id') ?? $request->query('merchantId') ?? $request->header('X-Merchant-ID'),
            'ipv4'        => $request->query('ipv4') ?? $request->query('ip_address'),
        ];

        $validator = Validator::make($payload, [
            'merchant_id' => 'required|string',
            'ipv4'        => 'nullable|ipv4',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        if ($payload['ipv4'] !== null && $payload['ipv4'] !== '') {
            $record = MerchantBlockedIp::where('merchant_id', $payload['merchant_id'])
                ->where('ip_address', $payload['ipv4'])
                ->first();

            if (!$record) {
                return response()->json([
                    'status'  => false,
                    'message' => 'IPv4 address not found for this merchant',
                    'data'    => null,
                ], 404);
            }

            return response()->json([
                'status'  => true,
                'message' => 'IPv4 address retrieved successfully',
                'data'    => $this->formatRecord($record),
            ], 200);
        }

        $records = MerchantBlockedIp::where('merchant_id', $payload['merchant_id'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'IPv4 addresses retrieved successfully',
            'count'   => $records->count(),
            'data'    => $records->map(fn (MerchantBlockedIp $r) => $this->formatRecord($r))->values(),
        ], 200);
    }
}
