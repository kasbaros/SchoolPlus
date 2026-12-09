<?php

namespace App\Http\Controllers\settings;

use App\Http\Controllers\Controller;
use App\Support\BrandPalette;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Settings → Branding: the school picks one colour and every page, for everyone
 * in the school, is drawn from the palette built from it.
 */
class BrandingController extends Controller
{
  /** How strongly the logo shows behind pages. Opacity lives in the layout. */
  public const WATERMARKS = ['off' => 'Off', 'faint' => 'Faint', 'soft' => 'Soft'];

  private const LOGO_MAX_SIDE = 600;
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
      'watermarks' => self::WATERMARKS,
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

  /**
   * Save the school's badge. The upload is decoded and re-encoded as PNG with GD,
   * which drops metadata and anything that isn't pixels, and is scaled to fit 600px.
   * SVG is refused because it can carry script.
   */
  public function uploadLogo(Request $request): RedirectResponse
  {
    $request->validate([
      'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=64,min_height=64'],
    ], [
      'logo.required' => 'Choose an image of your school badge.',
      'logo.mimes' => 'Use a PNG, JPG or WebP image. A PNG with a clear background looks best.',
      'logo.max' => 'That image is over 2 MB. Try a smaller copy.',
      'logo.dimensions' => 'That image is too small. Use one at least 64 pixels wide and tall.',
    ]);

    $img = @imagecreatefromstring(file_get_contents($request->file('logo')->getRealPath()));
    if (!$img) {
      return back()->withErrors(['logo' => 'That file could not be read as an image.']);
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1, self::LOGO_MAX_SIDE / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

    ob_start();
    imagepng($out, null, 8);
    $png = ob_get_clean();
    imagedestroy($img);
    imagedestroy($out);

    $school = Auth::user()->school;
    $old = $school->logo;
    $path = 'school-logos/' . $school->id . '-' . Str::random(12) . '.png';
    Storage::disk('public')->put($path, $png);

    try {
      $school->forceFill(['logo' => $path])->save();
    } catch (\Throwable $e) {
      Storage::disk('public')->delete($path); // leave no orphan behind
      throw $e;
    }
    if ($old && $old !== $path) {
      Storage::disk('public')->delete($old);
    }

    Log::info('School logo uploaded', ['school_id' => $school->id, 'path' => $path, 'by' => Auth::id()]);

    return redirect()->route('settings.branding')->with('success', 'Logo saved.');
  }

  public function removeLogo(): RedirectResponse
  {
    $school = Auth::user()->school;
    if ($school->logo) {
      Storage::disk('public')->delete($school->logo);
      Log::info('School logo removed', ['school_id' => $school->id, 'path' => $school->logo, 'by' => Auth::id()]);
      $school->forceFill(['logo' => null])->save();
    }

    return redirect()->route('settings.branding')->with('success', 'Logo removed.');
  }

  public function watermark(Request $request): RedirectResponse
  {
    $data = $request->validate(['logo_watermark' => ['required', 'in:' . implode(',', array_keys(self::WATERMARKS))]]);
    $school = Auth::user()->school;
    $school->forceFill($data)->save();

    return redirect()->route('settings.branding')->with('success', $data['logo_watermark'] === 'off'
      ? 'The logo no longer shows behind pages.'
      : 'Background logo set to ' . strtolower(self::WATERMARKS[$data['logo_watermark']]) . '.');
  }
}
