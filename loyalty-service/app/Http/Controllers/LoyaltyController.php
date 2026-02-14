<?php

namespace App\Http\Controllers\LoyaltyController;

use App\Models\LoyaltyAccount;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class LoyaltyController
{
    public function index(): JsonResponse
    {
        $accounts = LoyaltyAccount::all();
        return response()->json($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'points' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $account = LoyaltyAccount::create([
            'user_id' => $request->user_id,
            'points' => $request->points,
            'level' => $this->calculateLevel($request->points),
            'total_points_earned' => $request->points,
            'total_points_redeemed' => 0,
        ]);

        return response()->json($account, 201);
    }

    public function show(string $id): JsonResponse
    {
        $account = LoyaltyAccount::find($id);

        if (!$account) {
            return response()->json(['error' => 'Loyalty account not found'], 404);
        }

        return response()->json($account);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $account = LoyaltyAccount::find($id);

        if (!$account) {
            return response()->json(['error' => 'Loyalty account not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'points' => 'sometimes|integer|min:0',
            'level' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(['points', 'level']);
        
        if (isset($data['points'])) {
            $data['level'] = $this->calculateLevel($data['points']);
        }

        $account->update($data);

        return response()->json($account);
    }

    public function destroy(string $id): JsonResponse
    {
        $account = LoyaltyAccount::find($id);

        if (!$account) {
            return response()->json(['error' => 'Loyalty account not found'], 404);
        }

        $account->delete();

        return response()->json(['message' => 'Loyalty account deleted']);
    }

    public function trackPoints(string $id): JsonResponse
    {
        $account = LoyaltyAccount::find($id);

        if (!$account) {
            return response()->json(['error' => 'Loyalty account not found'], 404);
        }

        return response()->json([
            'user_id' => $account->user_id,
            'current_points' => $account->points,
            'level' => $account->level,
            'total_points_earned' => $account->total_points_earned,
            'total_points_redeemed' => $account->total_points_redeemed,
        ]);
    }

    public function addPoints(Request $request, string $id): JsonResponse
    {
        $account = LoyaltyAccount::find($id);

        if (!$account) {
            return response()->json(['error' => 'Loyalty account not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'points' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $account->increment('points', $request->points);
        $account->increment('total_points_earned', $request->points);
        $account->level = $this->calculateLevel($account->points);
        $account->save();

        // Emit points.added event
        event(new \App\Events\PointsAdded($account, $request->points));

        return response()->json([
            'message' => 'Points added successfully',
            'account' => $account
        ]);
    }

    public function deductPoints(Request $request, string $id): JsonResponse
    {
        $account = LoyaltyAccount::find($id);

        if (!$account) {
            return response()->json(['error' => 'Loyalty account not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'points' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($account->points < $request->points) {
            return response()->json(['error' => 'Insufficient points'], 400);
        }

        $account->decrement('points', $request->points);
        $account->increment('total_points_redeemed', $request->points);
        $account->level = $this->calculateLevel($account->points);
        $account->save();

        // Emit points.deducted event
        event(new \App\Events\PointsDeducted($account, $request->points));

        return response()->json([
            'message' => 'Points deducted successfully',
            'account' => $account
        ]);
    }

    public function calculateLevel(int $points): string
    {
        if ($points >= 1000) {
            return 'platinum';
        } elseif ($points >= 500) {
            return 'gold';
        } elseif ($points >= 100) {
            return 'silver';
        } else {
            return 'bronze';
        }
    }
}