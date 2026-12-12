<?php

namespace App\Services\students;

use App\Models\Classes;
use App\Models\Fees;
use App\Models\JournalEntry;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentIdentifier;
use App\Models\StudentImport;
use App\Models\StudentStatement;
use App\Services\accounting\GlPostingService;
use App\Services\accounting\JournalService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use RuntimeException;

/**
 * Student imports from a CSV or Excel file.
 *
 * Two modes:
 *  - add:    new students, each charged their fees balance in the current term
 *            (the same ledger line the old bulk upload wrote, so the books treat it alike).
 *  - update: existing students matched by student number or legacy code; only the
 *            details below change. Class, section, type and balance are left alone
 *            because they affect fees and have their own screens.
 *
 * The browser reads the file through read(), maps its columns, and sends the rows to
 * check() as often as the user edits them. save() checks again and writes only the rows
 * that pass; the rest go back to be fixed. Each save is kept as an import with its rows,
 * and the latest one can be undone while nothing has happened to those students since.
 */
class StudentImportService
{
  public const LEVELS = [
    'Baby' => 1, 'Middle' => 2, 'Top' => 3, 'P1' => 4, 'P2' => 5, 'P3' => 6,
    'P4' => 7, 'P5' => 8, 'P6' => 9, 'P7' => 10, 'S1' => 11, 'S2' => 12,
    'S3' => 13, 'S4' => 14, 'S5' => 15, 'S6' => 16, 'First Year' => 17,
    'Second Year' => 18, 'Third Year' => 19, 'Fourth Year' => 20,
  ];

  public const TYPES = ['default', 'USE', 'UPOLET', 'Non-USE', 'Non-UPOLET'];

  /** Field => [label, aliases]. Aliases are compared after norm(). */
  public const FIELDS = [
    'student_number' => ['Student number', ['student number', 'student no', 'student code', 'student id', 'code', 'student_number']],
    'legacy_code' => ['Legacy code', ['legacy code', 'old code', 'old student number', 'admission number', 'admission no', 'adm no', 'reg no', 'registration number']],
    'level' => ['Class', ['class name', 'class', 'level', 'class level']],
    'stream' => ['Stream', ['class stream', 'stream']],
    'first_name' => ['First name', ['first name', 'firstname', 'given name']],
    'surname' => ['Surname', ['surname', 'last name', 'lastname', 'family name']],
    'other_names' => ['Other names', ['other names', 'other name', 'middle name', 'middle names']],
    'fees_balance' => ['Fees balance', ['fees balance', 'balance', 'opening balance', 'fees']],
    'section' => ['Section', ['section', 'day boarding', 'residence']],
    'student_type' => ['Student type', ['student type', 'type']],
    'gender' => ['Gender', ['gender', 'sex']],
    'date_of_birth' => ['Date of birth', ['date of birth', 'dob', 'birth date', 'birthday']],
    'new_continuing' => ['New or continuing', ['new continuing', 'new or continuing']],
    'nationality' => ['Nationality', ['nationality']],
    'religion' => ['Religion', ['religion']],
    'district' => ['District', ['district', 'home district']],
    'house' => ['House', ['house']],
    'NIN' => ['NIN', ['nin', 'national id', 'national id number']],
    'LIN' => ['LIN', ['lin', 'learner id', 'learner identification number']],
    'parent_guardian' => ['Parent or guardian', ['parent guardian', 'parent', 'guardian', 'parent name', 'guardian name', 'parent guardian name']],
    'parent_guardian_contact' => ['Parent phone', ['parent guardian contact', 'parent contact', 'guardian contact', 'parent phone', 'guardian phone', 'phone', 'contact', 'telephone', 'phone number']],
  ];

  /** Template reference columns that are never data. */
  private const IGNORED = ['available streams', 'available classes'];

  /** Details an update may change. */
  public const UPDATABLE = ['first_name', 'surname', 'other_names', 'gender', 'date_of_birth', 'nationality', 'religion', 'district', 'house', 'NIN', 'LIN', 'parent_guardian', 'parent_guardian_contact'];

  private const MAX_ROWS = 3000;

  public function __construct(private StudentService $students)
  {
  }

  // ───────────────────────── Reading ─────────────────────────

  /**
   * Read a CSV or Excel file into a header row and data rows, and suggest which
   * column holds which field.
   *
   * @return array{headers: string[], rows: array<int, array{line:int, cells:string[]}>, mapping: array<int, ?string>, sheet: ?string}
   */
  public function read(UploadedFile $file, string $mode): array
  {
    $ext = strtolower($file->getClientOriginalExtension());
    $grid = in_array($ext, ['xlsx', 'xls', 'ods'], true) ? $this->readSpreadsheet($file->getRealPath()) : $this->readCsv($file->getRealPath());
    $sheet = $grid['sheet'];
    $lines = $grid['rows'];

    // The header is the row among the first six that names the most known columns.
    $best = null;
    $bestScore = 0;
    foreach (array_slice($lines, 0, 6, true) as $i => $r) {
      $score = count(array_filter($this->suggest($r['cells'], $mode)));
      if ($score > $bestScore) {
        $best = $i;
        $bestScore = $score;
      }
    }
    if ($best === null || $bestScore < 2) {
      throw new RuntimeException('No column names found. The first rows of the file should name the columns, such as first_name, surname and class Name.');
    }

    $headers = array_map(fn ($h) => trim((string) $h), $lines[$best]['cells']);
    $rows = [];
    foreach (array_slice($lines, $best + 1) as $r) {
      if (count(array_filter($r['cells'], fn ($c) => trim((string) $c) !== '')) === 0) {
        continue;
      }
      $rows[] = ['line' => $r['line'], 'cells' => array_map(fn ($c) => (string) $c, array_slice(array_pad($r['cells'], count($headers), ''), 0, count($headers)))];
    }
    if (count($rows) > self::MAX_ROWS) {
      throw new RuntimeException('The file has ' . count($rows) . ' rows. Import at most ' . self::MAX_ROWS . ' at a time; split the file into parts.');
    }

    return ['headers' => $headers, 'rows' => $rows, 'mapping' => $this->suggest($headers, $mode), 'sheet' => $sheet];
  }

  /** Column index => field (or null), one field per column at most. */
  public function suggest(array $headers, string $mode): array
  {
    $out = [];
    $used = [];
    foreach ($headers as $i => $h) {
      $n = $this->norm($h);
      $out[$i] = null;
      if ($n === '' || in_array($n, self::IGNORED, true)) {
        continue;
      }
      foreach (self::FIELDS as $field => [, $aliases]) {
        if (!isset($used[$field]) && (in_array($n, $aliases, true) || $n === $this->norm($field))) {
          $out[$i] = $field;
          $used[$field] = true;
          break;
        }
      }
    }
    // An update file from the old template has a legacy code but no student number: match on it.
    if ($mode === 'update' && !isset($used['student_number']) && isset($used['legacy_code'])) {
      $out[array_search('legacy_code', $out, true)] = 'student_number';
    }

    return $out;
  }

  private function norm(?string $s): string
  {
    $s = strtolower(trim((string) $s));
    $s = preg_replace('/\s*[\[(].*$/', '', $s);  // "date_of_birth (DD/MM/YYYY)" → "date_of_birth"
    $s = preg_replace('/[^a-z0-9]+/', ' ', $s);

    return trim($s);
  }

  private function readCsv(string $path): array
  {
    $text = (string) file_get_contents($path);
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    if (!mb_check_encoding($text, 'UTF-8')) {
      $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    $delimiter = substr_count(strtok($text, "\n") ?: '', ';') > substr_count(strtok($text, "\n") ?: '', ',') ? ';' : ',';

    $h = fopen('php://temp', 'r+');
    fwrite($h, $text);
    rewind($h);
    $rows = [];
    $line = 1;
    while (($cells = fgetcsv($h, 0, $delimiter)) !== false) {
      $rows[] = ['line' => $line, 'cells' => $cells === [null] ? [] : $cells];
      // A quoted cell can hold line breaks; count them so line numbers match the spreadsheet.
      $line += 1 + array_sum(array_map(fn ($c) => substr_count((string) $c, "\n"), $cells ?: []));
    }
    fclose($h);

    return ['rows' => $rows, 'sheet' => null];
  }

  private function readSpreadsheet(string $path): array
  {
    try {
      $reader = IOFactory::createReaderForFile($path);
      $reader->setReadDataOnly(false);
      $book = $reader->load($path);
    } catch (\Throwable $e) {
      throw new RuntimeException('The Excel file couldn’t be opened. Save it again in Excel and retry.');
    }
    $ws = $book->getSheet(0);
    $rows = [];
    foreach ($ws->getRowIterator() as $row) {
      $cells = [];
      $it = $row->getCellIterator();
      $it->setIterateOnlyExistingCells(false);
      foreach ($it as $cell) {
        $v = $cell->getValue();
        if ($v === null) {
          $cells[] = '';
        } elseif (is_numeric($v) && XlDate::isDateTime($cell)) {
          // Real dates come back as ISO, so day and month never swap.
          $cells[] = XlDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        } elseif (is_float($v) && floor($v) == $v && abs($v) < 1e15) {
          $cells[] = number_format($v, 0, '.', '');
        } else {
          $cells[] = trim((string) $cell->getFormattedValue());
        }
      }
      $rows[] = ['line' => $row->getRowIndex(), 'cells' => $cells];
      if (count($rows) > self::MAX_ROWS + 10) {
        break;
      }
    }

    return ['rows' => $rows, 'sheet' => $ws->getTitle()];
  }

  // ───────────────────────── Checking ─────────────────────────

  /**
   * Check mapped rows. Each row comes back with:
   *   status  ok | bad | skip
   *   issues  field => [level bad|warn, message]
   *   note    why a skipped row is skipped
   *   values  the cleaned values that would be saved (add) or the student matched (update)
   *   changes [field, label, from, to] for an update
   *
   * @param array<int, array{line:int, values: array<string,string>}> $rows
   */
  public function check(School $school, string $mode, array $rows): array
  {
    return $mode === 'update' ? $this->checkUpdate($school, $rows) : $this->checkAdd($school, $rows);
  }

  public function classOptions(School $school): array
  {
    return $this->classes($school)->map(fn ($c) => [
      'id' => (int) $c->id,
      'value' => $c->level_name . '|' . trim((string) $c->name),
      'label' => $c->display_name ?: $c->level_name,
      'level' => $c->level_name,
      'stream' => trim((string) $c->name),
      'order' => (int) $c->order,
    ])->sortBy('order')->values()->all();
  }

  private function classes(School $school)
  {
    return Classes::withoutGlobalScopes()->where('school_id', $school->id)->whereNull('deleted_at')
      ->get(['id', 'name', 'level', 'order', 'school_id']);
  }

  private function checkAdd(School $school, array $rows): array
  {
    $classes = $this->classes($school);
    $byOrder = $classes->groupBy(fn ($c) => (int) $c->order);

    // One query each for the names and codes already in the system.
    $existing = Student::withoutGlobalScopes()->where('school_id', $school->id)
      ->get(['id', 'first_name', 'surname', 'other_names', 'class_id', 'legacy_code']);
    $nameKey = fn ($f, $s, $o, $cls) => mb_strtolower(trim($f) . '|' . trim($s) . '|' . trim((string) $o) . '|' . $cls);
    $byName = [];
    foreach ($existing as $s) {
      $byName[$nameKey($s->first_name, $s->surname, $s->other_names, $s->class_id)] = $s;
    }
    $codes = collect($rows)->pluck('values.legacy_code')->map(fn ($c) => trim((string) $c))->filter()->unique()->values();
    $byCode = $codes->isEmpty() ? collect() : Student::withoutGlobalScopes()->whereIn('legacy_code', $codes)
      ->get(['id', 'school_id', 'first_name', 'surname', 'other_names', 'class_id', 'legacy_code'])->keyBy(fn ($s) => mb_strtolower($s->legacy_code));
    $identCodes = $codes->isEmpty() ? collect() : StudentIdentifier::withoutGlobalScopes()->where('school_id', $school->id)->whereIn('code', $codes)
      ->pluck('student_id', 'code')->mapWithKeys(fn ($v, $k) => [mb_strtolower($k) => $v]);

    $seenNames = [];
    $seenCodes = [];
    $out = [];
    foreach ($rows as $row) {
      $v = array_map(fn ($x) => is_string($x) ? trim($x) : (string) ($x ?? ''), $row['values'] ?? []);
      $issues = [];
      $clean = [];

      foreach (['first_name' => 'First name', 'surname' => 'Surname'] as $f => $label) {
        $clean[$f] = $this->tidyName($v[$f] ?? '');
        if ($clean[$f] === '') {
          $issues[$f] = ['bad', $label . ' is empty.'];
        }
      }
      $clean['other_names'] = $this->tidyName($v['other_names'] ?? '') ?: null;

      // Class: level then stream.
      $class = null;
      $level = $this->level($v['level'] ?? '');
      if (!$level) {
        $issues['level'] = ['bad', ($v['level'] ?? '') === '' ? 'Class is empty.' : '“' . $v['level'] . '” isn’t a class level. Use P1, S2, Baby and so on.'];
      } else {
        $choices = $byOrder->get(self::LEVELS[$level], collect());
        $class = $this->stream($choices, $v['stream'] ?? '');
        if (!$choices->count()) {
          $issues['level'] = ['bad', 'This school has no ' . $level . ' class.'];
        } elseif (!$class) {
          $names = $choices->map(fn ($c) => in_array(strtolower(trim((string) $c->name)), ['n/a', 'na', 'none', '-', ''], true) ? 'blank (no stream)' : trim((string) $c->name))->implode(' or ');
          $issues['stream'] = ['bad', ($v['stream'] ?? '') === '' ? $level . ' has more than one stream. Pick ' . $names . '.' : $level . ' has no stream “' . $v['stream'] . '”. Use ' . $names . '.'];
        }
      }
      $clean['class_id'] = $class?->id;

      // Fees balance: plain number; commas, spaces and "UGX" are dropped.
      $feesRaw = $v['fees_balance'] ?? '';
      $fees = preg_replace('/(ugx|shs?|\s|,)/i', '', $feesRaw);
      if ($fees === '') {
        $issues['fees_balance'] = ['bad', 'Fees balance is empty. Enter 0 if there is none.'];
      } elseif (!is_numeric($fees)) {
        $issues['fees_balance'] = ['bad', '“' . $feesRaw . '” isn’t a number.'];
      }
      $clean['fees_balance'] = is_numeric($fees) ? round((float) $fees, 2) : null;

      $section = strtolower($v['section'] ?? '');
      $clean['section'] = match (true) {
        // Stored the way most records have them.
        $section === 'day' || str_starts_with($section, 'day') => 'Day',
        str_starts_with($section, 'board') => 'Boarding',
        default => null,
      };
      if (!$clean['section']) {
        $issues['section'] = ['bad', $section === '' ? 'Section is empty. Use day or boarding.' : '“' . $v['section'] . '” isn’t a section. Use day or boarding.'];
      }

      $type = $v['student_type'] ?? '';
      $clean['student_type'] = collect(self::TYPES)->first(fn ($t) => strcasecmp($t, $type) === 0);
      if (!$clean['student_type']) {
        $issues['student_type'] = ['bad', ($type === '' ? 'Student type is empty.' : '“' . $type . '” isn’t a student type.') . ' Use ' . implode(', ', self::TYPES) . '.'];
      }

      $this->checkCommon($v, $clean, $issues);

      $legacy = $v['legacy_code'] ?? '';
      $clean['legacy_code'] = $legacy !== '' ? $legacy : null;
      $note = null;
      $status = null;
      if ($legacy !== '') {
        $k = mb_strtolower($legacy);
        $owner = $byCode->get($k);
        if (mb_strlen($legacy) < 3) {
          $issues['legacy_code'] = ['bad', 'Legacy code must be at least 3 characters.'];
        } elseif (mb_strlen($legacy) > 191) {
          $issues['legacy_code'] = ['bad', 'Legacy code is too long.'];
        } elseif (isset($seenCodes[$k])) {
          $issues['legacy_code'] = ['bad', 'Line ' . $seenCodes[$k] . ' has the same legacy code.'];
        } elseif ($owner && (int) $owner->school_id !== (int) $school->id) {
          $issues['legacy_code'] = ['bad', 'This code is already used by a student at another school. Codes must be unique; add a school prefix.'];
        } elseif ($owner) {
          $same = $class && (int) $owner->class_id === (int) $class->id && mb_strtolower($owner->first_name) === mb_strtolower($clean['first_name']) && mb_strtolower($owner->surname) === mb_strtolower($clean['surname']);
          if ($same) {
            $status = 'skip';
            $note = 'Already in the system with this code';
          } else {
            $issues['legacy_code'] = ['bad', 'Already used by ' . trim($owner->first_name . ' ' . $owner->surname) . '.'];
          }
        } elseif ($identCodes->has($k)) {
          $issues['legacy_code'] = ['bad', 'Already recorded as another student’s old code.'];
        }
        $seenCodes[$k] ??= $row['line'];
      }

      if (!$status && $class && $clean['first_name'] !== '' && $clean['surname'] !== '') {
        $key = $nameKey($clean['first_name'], $clean['surname'], $clean['other_names'], $class->id);
        if (isset($byName[$key])) {
          $status = 'skip';
          $note = 'Already in ' . $class->display_name . ' with the same names';
        } elseif (isset($seenNames[$key])) {
          $status = 'skip';
          $note = 'Same student as line ' . $seenNames[$key];
        } else {
          $seenNames[$key] = $row['line'];
        }
      }

      $hasBad = collect($issues)->contains(fn ($i) => $i[0] === 'bad');
      $out[] = [
        'line' => $row['line'],
        'status' => $hasBad ? 'bad' : ($status ?? 'ok'),
        'note' => $hasBad ? null : $note,
        'issues' => $this->issueMap($issues),
        'clean' => $clean,
        'class_label' => $class?->display_name,
      ];
    }

    return $out;
  }

  private function checkUpdate(School $school, array $rows): array
  {
    $numbers = collect($rows)->pluck('values.student_number')->map(fn ($c) => trim((string) $c))->filter()->unique()->values();
    $cols = array_merge(['id', 'class_id', 'student_code', 'legacy_code', 'deactivated', 'alumni'], self::UPDATABLE);
    $found = $numbers->isEmpty() ? collect() : Student::withoutGlobalScopes()->where('school_id', $school->id)
      ->where(fn ($q) => $q->whereIn('student_code', $numbers)->orWhereIn('legacy_code', $numbers))->get($cols);
    $idents = $numbers->isEmpty() ? collect() : StudentIdentifier::withoutGlobalScopes()->where('school_id', $school->id)->whereIn('code', $numbers)->pluck('student_id', 'code');
    $more = $idents->values()->diff($found->pluck('id'));
    if ($more->isNotEmpty()) {
      $found = $found->merge(Student::withoutGlobalScopes()->whereIn('id', $more)->get($cols));
    }
    $byNumber = [];
    foreach ($found as $s) {
      foreach ([$s->student_code, $s->legacy_code] as $c) {
        if ($c) {
          $byNumber[mb_strtolower($c)] = $s;
        }
      }
    }
    foreach ($idents as $code => $id) {
      $byNumber[mb_strtolower($code)] ??= $found->firstWhere('id', $id);
    }
    $classNames = $this->classes($school)->mapWithKeys(fn ($c) => [$c->id => $c->display_name]);

    $seen = [];
    $out = [];
    foreach ($rows as $row) {
      $v = array_map(fn ($x) => is_string($x) ? trim($x) : (string) ($x ?? ''), $row['values'] ?? []);
      $issues = [];
      $num = $v['student_number'] ?? '';
      $student = $num !== '' ? ($byNumber[mb_strtolower($num)] ?? null) : null;
      if ($num === '') {
        $issues['student_number'] = ['bad', 'Student number is empty, so the student can’t be found.'];
      } elseif (!$student) {
        $issues['student_number'] = ['bad', 'No student at this school has the number “' . $num . '”.'];
      } elseif (isset($seen[$student->id])) {
        $issues['student_number'] = ['bad', 'Line ' . $seen[$student->id] . ' updates the same student.'];
      }
      if ($student) {
        $seen[$student->id] ??= $row['line'];
      }

      // Blank cells leave the detail as it is; they never wipe it.
      $clean = [];
      foreach (['first_name', 'surname', 'other_names'] as $f) {
        if (($v[$f] ?? '') !== '') {
          $clean[$f] = $this->tidyName($v[$f]);
        }
      }
      $this->checkCommon($v, $clean, $issues, true);

      $changes = [];
      if ($student) {
        foreach (self::UPDATABLE as $f) {
          if (!array_key_exists($f, $clean) || $clean[$f] === null) {
            continue;
          }
          $from = $f === 'date_of_birth' ? ($student->date_of_birth ? Carbon::parse($student->date_of_birth)->toDateString() : null) : $student->{$f};
          if ((string) $from !== (string) $clean[$f]) {
            $changes[] = ['field' => $f, 'label' => self::FIELDS[$f][0], 'from' => $from === null || $from === '' ? null : (string) $from, 'to' => (string) $clean[$f]];
          }
        }
      }

      $hasBad = collect($issues)->contains(fn ($i) => $i[0] === 'bad');
      $out[] = [
        'line' => $row['line'],
        'status' => $hasBad ? 'bad' : ($changes ? 'ok' : 'skip'),
        'note' => !$hasBad && !$changes ? 'Nothing to change' : null,
        'issues' => $this->issueMap($issues),
        'clean' => array_intersect_key($clean, array_flip(array_column($changes, 'field'))),
        'changes' => $changes,
        'student' => $student ? [
          'id' => $student->id,
          'name' => trim($student->first_name . ' ' . $student->other_names . ' ' . $student->surname),
          'number' => $student->legacy_code ?: $student->student_code,
          'class' => $classNames[$student->class_id] ?? null,
          'inactive' => (bool) ($student->deactivated || $student->alumni),
        ] : null,
      ];
    }

    return $out;
  }

  /** Gender, date of birth and the free-text details, shared by both modes. */
  private function checkCommon(array $v, array &$clean, array &$issues, bool $update = false): void
  {
    $g = strtolower($v['gender'] ?? '');
    $clean['gender'] = match ($g) {
      'm', 'male', 'boy' => 'Male',
      'f', 'female', 'girl' => 'Female',
      default => null,
    };
    if ($g !== '' && !$clean['gender']) {
      $issues['gender'] = [$update ? 'bad' : 'warn', '“' . $v['gender'] . '” isn’t a gender' . ($update ? '' : ', so it will be left blank') . '. Use M, F, Male or Female.'];
    }

    $dob = $v['date_of_birth'] ?? '';
    $clean['date_of_birth'] = $dob === '' ? null : $this->date($dob);
    if ($dob !== '' && !$clean['date_of_birth']) {
      $issues['date_of_birth'] = ['bad', '“' . $dob . '” isn’t a date. Use DD/MM/YYYY, for example 31/12/2012.'];
    } elseif ($clean['date_of_birth'] && ($clean['date_of_birth'] > now()->toDateString() || $clean['date_of_birth'] < '1950-01-01')) {
      $issues['date_of_birth'] = ['bad', 'Date of birth ' . Carbon::parse($clean['date_of_birth'])->format('d/m/Y') . ' can’t be right.'];
    }

    foreach (['nationality', 'religion', 'district', 'house', 'NIN', 'LIN', 'parent_guardian', 'parent_guardian_contact'] as $f) {
      $val = $v[$f] ?? '';
      if ($val === '') {
        $clean[$f] = null;
        continue;
      }
      if (mb_strlen($val) > 191) {
        $issues[$f] = ['bad', self::FIELDS[$f][0] . ' is too long.'];
      }
      $clean[$f] = $f === 'parent_guardian' ? $this->tidyName($val) : $val;
    }
    $phone = $clean['parent_guardian_contact'] ?? null;
    if ($phone !== null) {
      $digits = preg_replace('/\D/', '', $phone);
      if (strlen($digits) === 9 && $digits[0] === '7') {
        $clean['parent_guardian_contact'] = '0' . $digits;  // Excel drops the leading 0 of 07…
      } elseif (strlen($digits) < 9) {
        $issues['parent_guardian_contact'] ??= ['warn', '“' . $phone . '” looks too short for a phone number.'];
      }
    }
    if (!$update) {
      $nc = strtolower($v['new_continuing'] ?? '');
      $clean['new_continuing'] = str_starts_with($nc, 'new') ? 'New' : (str_starts_with($nc, 'cont') ? 'Continuing' : null);
    }
  }

  private function issueMap(array $issues): array
  {
    $out = [];
    foreach ($issues as $f => [$level, $msg]) {
      $out[$f] = ['level' => $level, 'msg' => $msg];
    }

    return $out;
  }

  private function tidyName(string $s): string
  {
    // Spacing only: names keep the capitals they were typed with, as elsewhere in the school's records.
    return trim(preg_replace('/\s+/u', ' ', $s));
  }

  /** "s.3", "S 3", "senior 3", "p1", "baby class" → canonical level name. */
  public function level(string $raw): ?string
  {
    $s = strtolower(trim($raw));
    if ($s === '') {
      return null;
    }
    foreach (array_keys(self::LEVELS) as $name) {
      if (strtolower($name) === $s) {
        return $name;
      }
    }
    $s = preg_replace('/\b(class|section)\b/', '', $s);
    $s = preg_replace('/^(senior|sen)\s*/', 's', $s);
    $s = preg_replace('/^(primary|pri)\s*/', 'p', $s);
    $s = preg_replace('/[^a-z0-9]/', '', $s);
    if (in_array($s, ['baby', 'middle', 'top'], true)) {
      return ucfirst($s);
    }
    if (preg_match('/^([ps])([1-7])$/', $s, $m)) {
      $name = strtoupper($m[1]) . $m[2];

      return isset(self::LEVELS[$name]) ? $name : null;
    }

    return null;
  }

  /** The class for a stream within one level; a blank stream works when there's only one choice. */
  private function stream($choices, string $raw)
  {
    $s = strtolower(trim($raw));
    $blank = in_array($s, ['', 'n/a', 'na', 'none', '-'], true);
    foreach ($choices as $c) {
      $name = strtolower(trim((string) $c->name));
      if ($name === $s || ($blank && in_array($name, ['n/a', 'na', 'none', '-', ''], true))) {
        return $c;
      }
    }
    if ($blank && $choices->count() === 1) {
      return $choices->first();
    }

    return null;
  }

  /** Day first: 31/12/2012, 31-12-2012, 31.12.2012; or ISO 2012-12-31. */
  public function date(string $raw): ?string
  {
    $s = trim($raw);
    if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $s, $m)) {
      [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
    } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2,4})$/', $s, $m)) {
      [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
      if ($y < 100) {
        $y += $y > (int) now()->format('y') ? 1900 : 2000;
      }
      if ($mo > 12 && $d <= 12) {
        [$d, $mo] = [$mo, $d];  // clearly month first (12/31/2012)
      }
    } else {
      try {
        $dt = Carbon::parse($s);

        return $dt->year > 1900 ? $dt->toDateString() : null;
      } catch (\Throwable $e) {
        return null;
      }
    }

    return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
  }

  // ───────────────────────── Saving ─────────────────────────

  /**
   * Save the rows that pass. Returns the checked rows (so the page can keep the ones
   * that still need fixing) and the import record.
   */
  public function save(School $school, int $userId, string $mode, array $rows, ?string $fileName): array
  {
    $checked = $this->check($school, $mode, $rows);
    $ready = array_values(array_filter($checked, fn ($r) => $r['status'] === 'ok'));
    $counts = [
      'saved' => count($ready),
      'skipped' => count(array_filter($checked, fn ($r) => $r['status'] === 'skip')),
      'failed' => count(array_filter($checked, fn ($r) => $r['status'] === 'bad')),
    ];
    if (!$ready) {
      return ['import' => null, 'checked' => $checked, 'counts' => $counts];
    }

    $termId = $mode === 'add' ? $this->students->getCurrentTermId($school->id) : null;
    if ($mode === 'add' && !$termId) {
      throw new RuntimeException('There is no current term to add the students to. Set up the term first.');
    }

    $import = DB::transaction(function () use ($school, $userId, $mode, $ready, $fileName, $termId, $counts) {
      $import = StudentImport::create([
        'school_id' => $school->id,
        'user_id' => $userId,
        'mode' => $mode,
        'file_name' => $fileName ? mb_substr($fileName, 0, 191) : null,
        'term_id' => $termId,
        'saved_count' => $counts['saved'],
        'skipped_count' => $counts['skipped'],
        'failed_count' => $counts['failed'],
      ]);

      $mode === 'add' ? $this->writeAdds($school, $import, $ready, $termId) : $this->writeUpdates($school, $import, $ready);

      return $import;
    });

    return ['import' => $import, 'checked' => $checked, 'counts' => $counts];
  }

  private function writeAdds(School $school, StudentImport $import, array $ready, int $termId): void
  {
    $last = $this->students->getLastStudentCode($school->id);
    // The same reference the old bulk upload used, so the books post it as billing.
    $reference = 'BULK_UPLOAD_FEES_' . now()->format('YmdHis') . '_I' . $import->id;
    $items = [];
    foreach ($ready as $r) {
      $c = $r['clean'];
      $code = null;
      if (!$c['legacy_code']) {
        $code = $this->students->generateStudentCode($school, $last);
        $last++;
      }
      $student = Student::create([
        'school_id' => $school->id,
        'class_id' => $c['class_id'],
        'student_code' => $code,
        'legacy_code' => $c['legacy_code'],
        'first_name' => $c['first_name'],
        'surname' => $c['surname'],
        'other_names' => $c['other_names'],
        'fees_balance' => $c['fees_balance'],
        'new_continuing' => $c['new_continuing'] ?? null,
        'gender' => $c['gender'],
        'date_of_birth' => $c['date_of_birth'],
        'student_type' => $c['student_type'],
        'nationality' => $c['nationality'] ?? null,
        'religion' => $c['religion'] ?? null,
        'district' => $c['district'] ?? null,
        'section' => $c['section'],
        'house' => $c['house'] ?? null,
        'NIN' => $c['NIN'] ?? null,
        'LIN' => $c['LIN'] ?? null,
        'parent_guardian' => $c['parent_guardian'] ?? null,
        'parent_guardian_contact' => $c['parent_guardian_contact'] ?? null,
      ]);
      if ($student->legacy_code) {
        StudentIdentifier::create([
          'student_id' => $student->id,
          'school_id' => $school->id,
          'type' => 'legacy',
          'code' => $student->legacy_code,
          'source' => 'bulk-import-' . now()->format('Y'),
          'preferred_display' => true,
        ]);
      }
      $line = StudentStatement::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'term_id' => $termId,
        'transaction_date' => now(),
        'transaction_type' => 'debit',
        'description' => 'Fees to be paid',
        'narration' => 'Initial due amount',
        'amount' => $c['fees_balance'],
        'balance' => $c['fees_balance'],
        'reference' => $reference,
      ]);
      Fees::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'term_id' => $termId,
        'amount_paid' => 0,
        'amount_due' => $c['fees_balance'],
        'expected_amount' => $c['fees_balance'],
        'payment_date' => now(),
        'reference' => $reference,
      ]);
      $items[] = [
        'student_import_id' => $import->id,
        'student_id' => $student->id,
        'line' => $r['line'],
        'action' => 'added',
        'before' => null,
        'after' => json_encode(['statement_id' => $line->id, 'reference' => $reference]),
        'created_at' => now(),
        'updated_at' => now(),
      ];
    }
    DB::table('student_import_items')->insert($items);
  }

  private function writeUpdates(School $school, StudentImport $import, array $ready): void
  {
    $items = [];
    foreach ($ready as $r) {
      $student = Student::withoutGlobalScopes()->where('school_id', $school->id)->findOrFail($r['student']['id']);
      $before = [];
      foreach ($r['changes'] as $ch) {
        $before[$ch['field']] = $ch['from'];
      }
      $student->fill($r['clean'])->save();  // audited by AuditsChanges
      $items[] = [
        'student_import_id' => $import->id,
        'student_id' => $student->id,
        'line' => $r['line'],
        'action' => 'updated',
        'before' => json_encode($before),
        'after' => json_encode($r['clean']),
        'created_at' => now(),
        'updated_at' => now(),
      ];
    }
    DB::table('student_import_items')->insert($items);
  }

  // ───────────────────────── History and undo ─────────────────────────

  /** Recent imports, newest first, with whether the newest can be undone. */
  public function history(School $school, int $limit = 8): array
  {
    $imports = StudentImport::with('user:id,name')->where('school_id', $school->id)->latest('id')->limit($limit)->get();
    $latest = $imports->first(fn ($i) => !$i->undone_at);

    return $imports->map(function ($i) use ($latest) {
      $block = null;
      if ($latest && $i->id === $latest->id) {
        $block = $this->undoBlocker($i);
      }

      return [
        'id' => $i->id,
        'mode' => $i->mode,
        'file' => $i->file_name,
        'by' => $i->user?->name,
        'when' => $i->created_at?->diffForHumans(),
        'at' => $i->created_at?->format('d M Y, H:i'),
        'saved' => (int) $i->saved_count,
        'skipped' => (int) $i->skipped_count,
        'failed' => (int) $i->failed_count,
        'undone' => $i->undone_at?->format('d M Y'),
        'can_undo' => $latest && $i->id === $latest->id && !$block,
        'undo_block' => $block,
        'is_latest' => $latest && $i->id === $latest->id,
      ];
    })->all();
  }

  /** Why an import can't be undone, or null when it can. */
  public function undoBlocker(StudentImport $import): ?string
  {
    if ($import->undone_at) {
      return 'Already undone.';
    }
    $newer = StudentImport::where('school_id', $import->school_id)->where('id', '>', $import->id)->whereNull('undone_at')->exists();
    if ($newer) {
      return 'Only the latest import can be undone.';
    }
    $items = DB::table('student_import_items')->where('student_import_id', $import->id)->get();
    $ids = $items->pluck('student_id')->filter()->all();
    if (!$ids) {
      return null;
    }

    if ($import->mode === 'add') {
      $own = $items->map(fn ($i) => json_decode((string) $i->after, true)['statement_id'] ?? null)->filter()->all();
      $other = StudentStatement::withoutGlobalScopes()->whereIn('student_id', $ids)->whereNotIn('id', $own)->count();
      if ($other) {
        return 'Payments or charges have been recorded for these students since.';
      }
      foreach (['results' => 'Marks', 'topic_scores' => 'Topic scores', 'attendance' => 'Attendance', 'stream_moves' => 'Stream moves', 'student_financial_aid' => 'Financial aid', 'payment_plans' => 'Payment plans', 'promotions' => 'Promotions'] as $table => $what) {
        if (DB::getSchemaBuilder()->hasTable($table) && DB::table($table)->whereIn('student_id', $ids)->exists()) {
          return $what . ' have been recorded for these students since.';
        }
      }
    }

    return null;
  }

  /** Undo the latest import. Returns how many students were removed or restored. */
  public function undo(StudentImport $import, int $userId): array
  {
    if ($block = $this->undoBlocker($import)) {
      throw new RuntimeException($block);
    }

    return DB::transaction(function () use ($import, $userId) {
      $locked = StudentImport::whereKey($import->id)->lockForUpdate()->first();
      if ($locked->undone_at) {
        throw new RuntimeException('Already undone.');
      }
      $items = DB::table('student_import_items')->where('student_import_id', $import->id)->get();
      $done = 0;
      $kept = 0;

      if ($import->mode === 'add') {
        $statementIds = $items->map(fn ($i) => json_decode((string) $i->after, true)['statement_id'] ?? null)->filter()->values();
        // Cancel the billing in the books before the lines go.
        $entries = JournalEntry::withoutGlobalScopes()->where('school_id', $import->school_id)
          ->where('source_type', GlPostingService::SOURCE)->whereIn('source_id', $statementIds)
          ->where('status', 'posted')->whereNull('reversed_by_id')->with('lines')->get();
        foreach ($entries as $entry) {
          app(JournalService::class)->reverse($entry, $userId, max(now()->toDateString(), $entry->entry_date->toDateString()), 'Student import #' . $import->id . ' undone');
        }
        $ids = $items->pluck('student_id')->filter()->all();
        foreach (Student::withoutGlobalScopes()->whereIn('id', $ids)->get() as $s) {
          $s->delete();  // statements, fees rows and identifiers cascade
          $done++;
        }
      } else {
        foreach ($items as $item) {
          $student = Student::withoutGlobalScopes()->find($item->student_id);
          if (!$student) {
            continue;
          }
          $before = json_decode((string) $item->before, true) ?: [];
          $after = json_decode((string) $item->after, true) ?: [];
          $restore = [];
          foreach ($before as $f => $old) {
            $now = $f === 'date_of_birth' && $student->date_of_birth ? Carbon::parse($student->date_of_birth)->toDateString() : $student->{$f};
            // Only put back what nobody has changed since.
            if ((string) $now === (string) ($after[$f] ?? '')) {
              $restore[$f] = $old;
            } else {
              $kept++;
            }
          }
          if ($restore) {
            $student->fill($restore)->save();
            $done++;
          }
        }
      }

      $locked->update(['undone_at' => now(), 'undone_by' => $userId]);
      Log::info('Student import undone', ['import' => $import->id, 'mode' => $import->mode, 'count' => $done]);

      return ['count' => $done, 'kept' => $kept];
    });
  }

  // ───────────────────────── Templates ─────────────────────────

  /** Current students as an Excel sheet to correct and upload in update mode. */
  public function updateSheet(School $school, ?int $classId = null): string
  {
    $cols = ['student_number', 'class', 'first_name', 'surname', 'other_names', 'gender', 'date_of_birth', 'nationality', 'religion', 'district', 'house', 'NIN', 'LIN', 'parent_guardian', 'parent_guardian_contact'];
    $classes = $this->classes($school)->keyBy('id');
    $q = Student::withoutGlobalScopes()->where('school_id', $school->id)
      ->where(fn ($q) => $q->whereNull('deactivated')->orWhere('deactivated', 0))
      ->where(fn ($q) => $q->whereNull('alumni')->orWhere('alumni', 0))
      ->when($classId, fn ($q) => $q->where('class_id', $classId))
      ->orderBy('class_id')->orderBy('surname')->orderBy('first_name');

    $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $ws = $book->getActiveSheet();
    $ws->setTitle('Students');
    $ws->fromArray($cols, null, 'A1');
    $r = 2;
    foreach ($q->cursor() as $s) {
      $vals = [
        $s->legacy_code ?: $s->student_code,
        $classes[$s->class_id]->display_name ?? '',
        $s->first_name, $s->surname, $s->other_names, $s->gender,
        $s->date_of_birth ? Carbon::parse($s->date_of_birth)->format('d/m/Y') : '',
        $s->nationality, $s->religion, $s->district, $s->house, $s->NIN, $s->LIN, $s->parent_guardian, $s->parent_guardian_contact,
      ];
      foreach ($vals as $i => $val) {
        // Text cells keep leading zeros on phone numbers and stop Excel guessing dates.
        $ws->setCellValueExplicit([$i + 1, $r], (string) ($val ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
      }
      $r++;
    }
    $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($cols));
    $ws->getStyle('A1:' . $last . '1')->getFont()->setBold(true);
    $ws->getStyle('A2:B' . max(2, $r - 1))->getFont()->getColor()->setRGB('6B7480');
    $ws->getStyle('A1:' . $last . max(2, $r))->getNumberFormat()->setFormatCode('@');
    $ws->freezePane('C2');
    foreach (range(1, count($cols)) as $i) {
      $ws->getColumnDimensionByColumn($i)->setAutoSize(true);
    }

    $path = tempnam(sys_get_temp_dir(), 'stu') . '.xlsx';
    IOFactory::createWriter($book, 'Xlsx')->save($path);

    return $path;
  }
}
