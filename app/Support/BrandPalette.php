<?php

namespace App\Support;

/**
 * Turns one school colour into the --brand-* palette every page uses.
 *
 * The ramp (50 … 900) always has the same perceived lightness at each step,
 * whatever the hue, so text and buttons stay readable for any colour a school
 * picks. The school's own colour is kept exactly at the step closest to it.
 * Fills (buttons, badges) use the school's colour when text on it is readable;
 * links and icons on white use a shade that passes 4.5:1 against white. Dark
 * mode uses lighter shades.
 */
class BrandPalette
{
  /** SchoolPlus indigo: what every school gets until it picks a colour. */
  public const DEFAULT = '#4F46E5';

  /** OKLCH lightness per step (taken from a well-balanced indigo ramp). */
  private const STEPS = [
    50 => 0.962, 100 => 0.930, 200 => 0.870, 300 => 0.785, 400 => 0.680,
    500 => 0.585, 600 => 0.511, 700 => 0.457, 800 => 0.398, 900 => 0.359,
  ];

  /** Chroma per step, relative to the colour's own chroma (pale and deep steps carry less). */
  private const CHROMA = [
    50 => 0.10, 100 => 0.20, 200 => 0.40, 300 => 0.65, 400 => 0.90,
    500 => 1.0, 600 => 1.0, 700 => 0.92, 800 => 0.80, 900 => 0.65,
  ];

  /** A few starting points for the branding page. */
  public const PRESETS = [
    'Indigo' => '#4F46E5', 'Royal blue' => '#1D4ED8', 'Sky' => '#0284C7', 'Teal' => '#0F766E',
    'Green' => '#15803D', 'Olive' => '#4D7C0F', 'Maroon' => '#9F1239', 'Red' => '#B91C1C',
    'Orange' => '#C2410C', 'Gold' => '#B45309', 'Purple' => '#7E22CE', 'Navy' => '#1E3A8A',
  ];

  public static function normalize(?string $hex): ?string
  {
    $hex = strtoupper(trim((string) $hex));
    if (preg_match('/^#?([0-9A-F]{3})$/', $hex, $m)) {
      $hex = '#' . implode('', array_map(fn ($c) => $c . $c, str_split($m[1])));
    } elseif (preg_match('/^#?([0-9A-F]{6})$/', $hex, $m)) {
      $hex = '#' . $m[1];
    } else {
      return null;
    }
    return $hex;
  }

  /**
   * @return array{base: string, steps: array<int, string>, button: string, button_ink: string, text: string,
   *   button_dark: string, button_dark_ink: string, text_dark: string, anchor: int, contrast: float, warnings: string[]}
   */
  public static function make(?string $hex): array
  {
    $base = self::normalize($hex) ?? self::DEFAULT;
    [$L, $C, $H] = self::toOklch($base);

    // Greys and near-greys get a faint tint instead of a forced hue.
    $C = max($C, 0.0);
    $steps = [];
    foreach (self::STEPS as $step => $lightness) {
      $steps[$step] = self::fromOklch($lightness, $C * self::CHROMA[$step], $H);
    }

    // Keep the school's exact colour at the step nearest to it.
    $anchor = 500;
    $best = INF;
    foreach (self::STEPS as $step => $lightness) {
      if (abs($lightness - $L) < $best) {
        $best = abs($lightness - $L);
        $anchor = $step;
      }
    }
    $steps[$anchor] = $base;

    // Buttons: the school's colour itself when it reads well with white or near-black text,
    // otherwise the 600 step, darkened further until white text passes.
    $warnings = [];
    $button = $base;
    $ink = self::bestInk($button);
    if (self::contrast($button, $ink) < 4.5) {
      $button = $steps[600];
      for ($l = self::STEPS[600]; self::contrast($button, '#FFFFFF') < 4.5 && $l > 0.25; $l -= 0.02) {
        $button = self::fromOklch($l, $C, $H);
      }
      $ink = '#FFFFFF';
      $warnings[] = 'This colour is too light for buttons with readable text, so buttons and links use a deeper shade of it.';
    }

    // Links, icons and coloured text on white: the button colour if it reads, else a deeper step.
    $text = $button;
    if (self::contrast($text, '#FFFFFF') < 4.5) {
      foreach ([600, 700, 800, 900] as $step) {
        $text = $steps[$step];
        if (self::contrast($text, '#FFFFFF') >= 4.5) {
          break;
        }
      }
      if (!$warnings) {
        $warnings[] = 'Buttons use this colour with dark text. Links and icons use a deeper shade of it so they stay readable on white.';
      }
    }

    // Dark mode reads better with a lighter shade on dark surfaces.
    $buttonDark = $steps[400];
    $inkDark = self::bestInk($buttonDark);
    $textDark = $steps[300];

    return [
      'base' => $base,
      'steps' => $steps,
      'button' => $button,
      'button_ink' => $ink,
      'text' => $text,
      'button_dark' => $buttonDark,
      'button_dark_ink' => $inkDark,
      'text_dark' => $textDark,
      'anchor' => $anchor,
      'contrast' => round(self::contrast($button, $ink), 2),
      'warnings' => $warnings,
    ];
  }

  /** The :root block injected into every page. */
  public static function css(?string $hex): string
  {
    $v = self::vars($hex);
    $join = fn (array $vars) => implode(';', array_map(fn ($k, $val) => "{$k}: {$val}", array_keys($vars), $vars));
    return ':root{' . $join($v['light']) . '}html body[data-theme="dark"]{' . $join($v['dark']) . '}';
  }

  /**
   * Custom properties for light mode and the overrides for dark mode.
   *
   * @return array{light: array<string, string>, dark: array<string, string>}
   */
  public static function vars(?string $hex): array
  {
    $p = self::make($hex);
    $rgb = fn (string $c) => implode(', ', self::rgb($c));
    $light = [];
    foreach ($p['steps'] as $step => $color) {
      $light["--brand-{$step}"] = $color;
      $light["--brand-{$step}-rgb"] = $rgb($color);
    }
    $light += [
      '--brand-grad' => self::gradient($p),
      // Text on the gradient. Same in both modes, because the gradient is too.
      '--brand-grad-ink' => $p['button_ink'],
      '--brand' => $p['button'],
      '--brand-rgb' => $rgb($p['button']),
      '--brand-ink' => $p['button_ink'],
      '--brand-hover' => self::shade($p['button'], $p['button_ink'] === '#FFFFFF' ? -0.05 : -0.04),
      '--brand-text' => $p['text'],
      '--brand-text-rgb' => $rgb($p['text']),
      // Bootstrap's own primary follows the brand
      '--bs-primary' => $p['button'],
      '--bs-primary-rgb' => $rgb($p['button']),
      '--bs-link-color' => $p['text'],
      '--bs-link-color-rgb' => $rgb($p['text']),
      '--bs-link-hover-color' => self::shade($p['text'], -0.06),
      '--bs-primary-bg-subtle' => $p['steps'][100],
      '--bs-primary-border-subtle' => $p['steps'][200],
      '--bs-primary-text-emphasis' => $p['steps'][800],
    ];
    $dark = [
      '--brand' => $p['button_dark'],
      '--brand-rgb' => $rgb($p['button_dark']),
      '--brand-ink' => $p['button_dark_ink'],
      '--brand-hover' => self::shade($p['button_dark'], 0.05),
      '--brand-text' => $p['text_dark'],
      '--brand-text-rgb' => $rgb($p['text_dark']),
      '--bs-link-color' => $p['steps'][300],
      '--bs-link-color-rgb' => $rgb($p['steps'][300]),
      '--bs-link-hover-color' => $p['steps'][200],
    ];
    return ['light' => $light, 'dark' => $dark];
  }

  /**
   * The glossy button gradient. SchoolPlus keeps its blue-indigo-violet sweep;
   * a school colour gets neighbouring hues of itself at button lightness, so the
   * button's text stays readable across the whole gradient.
   */
  private static function gradient(array $p): string
  {
    if ($p['base'] === self::DEFAULT) {
      return 'linear-gradient(115deg, #4C8DFF 0%, #6366F1 50%, #8B5CF6 100%)';
    }
    [$L, $C, $H] = self::toOklch($p['button']);
    $whiteInk = $p['button_ink'] === '#FFFFFF';
    $a = self::fromOklch(min(0.95, $L + ($whiteInk ? 0.07 : 0.04)), $C, fmod($H + 348, 360));
    $b = self::fromOklch(max(0.2, $L - ($whiteInk ? 0.04 : 0.0)), $C, fmod($H + 12, 360));
    // Never let the ends drop below readable contrast with the ink
    foreach ([&$a, &$b] as &$end) {
      for ($i = 0; $i < 10 && self::contrast($end, $p['button_ink']) < 4.5; $i++) {
        [$l2, $c2, $h2] = self::toOklch($end);
        $end = self::fromOklch($whiteInk ? $l2 - 0.03 : $l2 + 0.03, $c2, $h2);
      }
    }
    unset($end);
    return "linear-gradient(115deg, {$a} 0%, {$p['button']} 50%, {$b} 100%)";
  }

  // ---------------------------------------------------------------------------
  // Colour maths (sRGB <-> OKLab), WCAG contrast
  // ---------------------------------------------------------------------------

  /** @return int[] */
  public static function rgb(string $hex): array
  {
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
  }

  public static function contrast(string $a, string $b): float
  {
    $la = self::luminance($a);
    $lb = self::luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  private static function bestInk(string $bg): string
  {
    return self::contrast($bg, '#FFFFFF') >= self::contrast($bg, '#0F172A') ? '#FFFFFF' : '#0F172A';
  }

  private static function shade(string $hex, float $deltaL): string
  {
    [$L, $C, $H] = self::toOklch($hex);
    return self::fromOklch(max(0, min(1, $L + $deltaL)), $C, $H);
  }

  private static function luminance(string $hex): float
  {
    [$r, $g, $b] = array_map(fn ($v) => self::toLinear($v / 255), self::rgb($hex));
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
  }

  private static function toLinear(float $c): float
  {
    return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
  }

  private static function fromLinear(float $c): float
  {
    return $c <= 0.0031308 ? 12.92 * $c : 1.055 * ($c ** (1 / 2.4)) - 0.055;
  }

  /** @return float[] [L, C, H in degrees] */
  public static function toOklch(string $hex): array
  {
    [$r, $g, $b] = array_map(fn ($v) => self::toLinear($v / 255), self::rgb($hex));
    $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
    $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
    $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
    [$l, $m, $s] = [self::cbrt($l), self::cbrt($m), self::cbrt($s)];
    $L = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
    $A = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
    $B = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
    $H = rad2deg(atan2($B, $A));
    return [$L, sqrt($A * $A + $B * $B), $H < 0 ? $H + 360 : $H];
  }

  /** Nearest in-gamut sRGB colour: chroma is reduced until it fits. */
  public static function fromOklch(float $L, float $C, float $H): string
  {
    for ($i = 0; $i < 40; $i++) {
      $rgb = self::oklchToLinear($L, $C, $H);
      if (min($rgb) >= -0.0005 && max($rgb) <= 1.0005) {
        break;
      }
      $C *= 0.92;
    }
    return sprintf('#%02X%02X%02X', ...array_map(
      fn ($c) => (int) round(max(0, min(1, self::fromLinear(max(0, min(1, $c))))) * 255),
      self::oklchToLinear($L, $C, $H)
    ));
  }

  /** @return float[] linear sRGB, possibly out of gamut */
  private static function oklchToLinear(float $L, float $C, float $H): array
  {
    $A = $C * cos(deg2rad($H));
    $B = $C * sin(deg2rad($H));
    $l = ($L + 0.3963377774 * $A + 0.2158037573 * $B) ** 3;
    $m = ($L - 0.1055613458 * $A - 0.0638541728 * $B) ** 3;
    $s = ($L - 0.0894841775 * $A - 1.2914855480 * $B) ** 3;
    return [
      4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
      -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
      -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
    ];
  }

  private static function cbrt(float $v): float
  {
    return $v < 0 ? -((-$v) ** (1 / 3)) : $v ** (1 / 3);
  }
}
