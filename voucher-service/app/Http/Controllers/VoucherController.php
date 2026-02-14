<?php

namespace App\Http\Controllers\VoucherController;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class VoucherController
{
    public function index(): JsonResponse
    {
        $vouchers = Voucher::all();
        return response()->json($vouchers);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|unique:vouchers,code',
            'user_id' => 'required|exists:users,id',
            'points' => 'required|integer|min:1',
            'expires_at' => 'required|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $voucher = Voucher::create([
            'code' => $request->code,
            'user_id' => $request->user_id,
            'points' => $request->points,
            'status' => 'active',
            'expires_at' => $request->expires_at,
        ]);

        // Emit voucher.created event
        event(new \App\Events\VoucherCreated($voucher));

        return response()->json($voucher, 201);
    }

    public function show(string $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if (!$voucher) {
            return response()->json(['error' => 'Voucher not found'], 404);
        }

        return response()->json($voucher);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if (!$voucher) {
            return response()->json(['error' => 'Voucher not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:active,redeemed,expired',
            'expires_at' => 'sometimes|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $voucher->update($request->only(['status', 'expires_at']));

        return response()->json($voucher);
    }

    public function destroy(string $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if (!$voucher) {
            return response()->json(['error' => 'Voucher not found'], 404);
        }

        $voucher->delete();

        return response()->json(['message' => 'Voucher deleted']);
    }

    public function redeem(string $id): JsonResponse
    {
        // Concurrency-safe redemption using database transaction
        $voucher = DB::transaction(function () use ($id) {
            $voucher = Voucher::where('id', $id)
                ->lockForUpdate() // Prevent concurrent updates
                ->first();

            if (!$voucher) {
                throw new \Exception('Voucher not found');
            }

            if ($voucher->status !== 'active') {
                throw new \Exception('Voucher is not active');
            }

            if ($voucher->expires_at < now()) {
                $voucher->update(['status' => 'expired']);
                throw new \Exception('Voucher has expired');
            }

            $voucher->update([
                'status' => 'redeemed',
                'redeemed_at' => now(),
            ]);

            return $voucher;
        }, 3); // Retry up to 3 times on deadlock

        if (!$voucher instanceof Voucher) {
            return response()->json(['error' => $voucher], 400);
        }

        // Emit voucher.redeemed event
        event(new \App\Events\VoucherRedeemed($voucher));

        return response()->json(['message' => 'Voucher redeemed successfully', 'voucher' => $voucher]);
    }

    public function expire(string $id): JsonResponse
    {
        $voucher = Voucher::find($id);

        if (!$voucher) {
            return response()->json(['error' => 'Voucher not found'], 404);
        }

        $voucher->update([
            'status' => 'expired',
        ]);

        // Emit voucher.expired event
        event(new \App\Events\VoucherExpired($voucher));

        return response()->json(['message' => 'Voucher expired successfully', 'voucher' => $voucher]);
    }
}