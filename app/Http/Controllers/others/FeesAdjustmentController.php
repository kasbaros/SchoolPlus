<?php

namespace App\Http\Controllers\others;

use App\Http\Controllers\Controller;
use App\Models\FeesAdjustment;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeesAdjustmentController extends Controller
{

  public function store(Request $request): RedirectResponse
  {
    $validatedData = $request->validate([
      'school_id' => 'required|exists:schools,id',
      'fee_name' => 'required|string|max:255',
      'amount' => 'required|numeric',
      'adjustment_type' => 'required|in:increment,decrement',
    ]);

    DB::table('fee_adjustments')->insert([
      'school_id' => $validatedData['school_id'],
      'fee_name' => $validatedData['fee_name'],
      'amount' => $validatedData['amount'],
      'adjustment_type' => $validatedData['adjustment_type'],
      'created_at' => now(),
      'updated_at' => now(),
    ]);

    return redirect()->route('feesStructures.index')->with('success', 'Fee adjustment created successfully');
  }

  public function edit($id): JsonResponse
  {
    $adjustment = FeesAdjustment::findOrFail($id);

    return response()->json([
      'adjustment' => $adjustment,
    ]);
  }

  public function update(Request $request, $id): RedirectResponse
  {
    try {
      $validated = $request->validate([
        'fee_name' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0',
        'adjustment_type' => 'required|in:increment,decrement',
      ]);

      $adjustment = FeesAdjustment::findOrFail($id);

      $adjustment->update($validated);

      return redirect()->route('feesStructures.index')
        ->with('success', 'Fee Adjustment updated successfully!');

    } catch (Exception $e) {
      return redirect()->back()
        ->with('error', 'Failed to update fee adjustment.');
    }
  }

  public function destroy($id): RedirectResponse
  {
    $adjustment = FeesAdjustment::findOrFail($id);

    $adjustment->delete();

    return redirect()->route('feesStructures.index')->with('success', 'Fee Adjustment deleted successfully!');
  }
}
