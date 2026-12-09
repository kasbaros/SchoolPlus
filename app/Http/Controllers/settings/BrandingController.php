<?php

namespace App\Http\Controllers\settings;

use App\Http\Controllers\Controller;
use App\Support\BrandPalette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Settings → Branding: the school picks one colour and every page, for everyone
 * in the school, is drawn from the palette built from it.
 */
class BrandingController extends Controller
{
  public function show()
  {
    $school = Auth::user()->school;
    $current = BrandPalette::normalize($school->brand_color) ?? BrandPalette::DEFAULT;

    return view('content.settings.branding', [
      'school' => $school,
      'current' => $current,
      'isDefault' => $school->brand_color === null,
      'palette' => BrandPalette::make($current),
      'presets' => BrandPalette::PRESETS,
      'updatedBy' => $school->brand_updated_by ? optional(\App\Models\User::find($school->brand_updated_by))->name : null,
    ]);
  }

  /** Palette for the live preview while a colour is being picked. Nothing is saved. */
  public function preview(Request $request): JsonResponse
  {
    $color = BrandPalette::normalize($request->query('color'));
    if (!$color) {
      return response()->json(['message' => 'Use a colour like #1D4ED8.'], 422);
    }
    $palette = BrandPalette::make($color);

    return response()->json([
      'vars' => BrandPalette::vars($color),
      'steps' => $palette['steps'],
      'button' => $palette['button'],
      'contrast' => $palette['contrast'],
      'warnings' => $palette['warnings'],
    ]);
  }

  public function update(Request $request): RedirectResponse
  {
    $request->validate(['brand_color' => ['required', 'string']], ['brand_color.required' => 'Pick a colour first.']);
    $color = BrandPalette::normalize($request->input('brand_color'));
    if (!$color) {
      return back()->withErrors(['brand_color' => 'Use a colour like #1D4ED8.'])->withInput();
    }

    $school = Auth::user()->school;
    $old = $school->brand_color;
    $school->forceFill([
      'brand_color' => $color === BrandPalette::DEFAULT ? null : $color,
      'brand_updated_at' => now(),
      'brand_updated_by' => Auth::id(),
    ])->save();

    Log::info('School colour changed', ['school_id' => $school->id, 'from' => $old, 'to' => $school->brand_color, 'by' => Auth::id()]);

    return redirect()->route('settings.branding')->with('success', "Saved. Everyone at {$school->name} now sees SchoolPlus in this colour.");
  }

  public function reset(): RedirectResponse
  {
    $school = Auth::user()->school;
    $old = $school->brand_color;
    $school->forceFill(['brand_color' => null, 'brand_updated_at' => now(), 'brand_updated_by' => Auth::id()])->save();

    Log::info('School colour reset to default', ['school_id' => $school->id, 'from' => $old, 'by' => Auth::id()]);

    return redirect()->route('settings.branding')->with('success', 'Back to the SchoolPlus colours.');
  }
}
