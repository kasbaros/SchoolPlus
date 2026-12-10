<?php

namespace App\Services\departments;

use App\Models\Department;
use App\Models\Subject;
use Illuminate\Support\Collection;

/**
 * Works out which subjects and teachers usually belong in a department, so the
 * pickers can list those first. Advisory only: nothing is blocked.
 *
 * Subjects, teacher specialisations and department names are reduced to
 * "areas" (math, science, language …). A subject or teacher fits a department
 * when they share an area. Departments with no recognisable area (e.g. "Lower
 * Primary") get no suggestions, and the pickers show their plain list.
 */
class DepartmentMatcher
{
  /**
   * area => regex on lower-cased text. Order matters: an earlier area takes the
   * words it matched, so "Computer Science" is ICT, not Science.
   */
  private const AREAS = [
    'ict' => '/\b(ict|computer\w*(\s+(science|studies))?|computing|information technology)\b/',
    'math' => '/\b(math\w*)\b/',
    'science' => '/\b(biology|chemistry|physics|sciences?)\b/',
    'religious' => '/\b(religious\w*|religion|divinity|cre|ire|islam\w*|christian\w*|bible)\b/',
    'business' => '/\b(entrepreneur\w*|economics|commerce|accounts?|accounting|business)\b/',
    'agri' => '/\b(agricultur\w*|farming)\b/',
    'home' => '/\b(nutrition|food( technology)?|home economics|catering)\b/',
    'pe' => '/\b(physical education|pe|sports?|games)\b/',
    'music' => '/\b(music|performing( arts?)?|drama|dance)\b/',
    'art' => '/\b(arts?|design|drawing|crafts?|technology|cape)\b/',
    'humanities' => '/\b(history|geography|political|social studies|sst|citizenship|humanities)\b/',
    'language' => '/\b(english|literature|literacy|kiswahili|swahili|french|german|arabic|latin|chinese|luganda|lusoga|runyankore|rukiga|rutooro|runyoro|ateso|lango|acholi|languages?|reading|general paper)\b/',
  ];

  /** department code => areas it covers (codes the seeder and the app suggest) */
  private const CODES = [
    'MATH' => ['math'], 'MAT' => ['math'],
    'SCI' => ['science'],
    'LANG' => ['language'],
    'HUM' => ['humanities'], 'SST' => ['humanities'],
    'REL' => ['religious'], 'RE' => ['religious'],
    'BUS' => ['business'],
    'ICT' => ['ict'],
    'AGRI' => ['agri'],
    'PE' => ['pe'],
    'ARTS' => ['art'],
    'CA' => ['art', 'music'],
    'MPA' => ['music'],
    'HEC' => ['home'],
    'VOC' => ['home', 'agri', 'art'],
  ];

  /** Areas named in a piece of text (subject name, specialisation, department name). */
  public function areasOf(?string $text): array
  {
    $t = ' ' . strtolower(str_replace('&', ' and ', (string) $text)) . ' ';
    $found = [];
    foreach (self::AREAS as $area => $re) {
      if (preg_match($re, $t)) {
        $found[] = $area;
        $t = preg_replace($re, ' ', $t);
      }
    }
    return $found;
  }

  /** Areas a department covers: from its code, else from its name. */
  public function departmentAreas(Department $d): array
  {
    $code = strtoupper(trim((string) $d->code));
    return self::CODES[$code] ?? $this->areasOf($d->name);
  }

  public function subjectAreas(Subject $s): array
  {
    return $this->areasOf($s->name);
  }

  public function fits(array $deptAreas, array $itemAreas): bool
  {
    return (bool) array_intersect($deptAreas, $itemAreas);
  }

  /**
   * For an item that doesn't fit, the name of the school department it usually
   * belongs in (first department sharing an area), or null.
   *
   * @param Collection<int, Department> $departments the school's departments
   */
  public function usualHome(array $itemAreas, Collection $departments, ?int $exceptId = null): ?string
  {
    if (!$itemAreas) {
      return null;
    }
    foreach ($departments as $d) {
      if ($d->id !== $exceptId && $this->fits($this->departmentAreas($d), $itemAreas)) {
        return $d->name;
      }
    }
    return null;
  }
}
