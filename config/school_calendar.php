<?php

/*
|--------------------------------------------------------------------------
| School calendar used by "Set up the year's terms"
|--------------------------------------------------------------------------
|
| The Terms page suggests a year's terms in this order:
|   1. the school's own dates for the same term in an earlier year,
|   2. the official dates for that year below, when we have them,
|   3. the typical dates below.
| The school always sees and can change the dates before anything is saved.
|
| 'years' holds the Ministry of Education calendar once it is published.
| Add a year like this (start and end of each term, Y-m-d):
|
|   2027 => [
|     '1st Term' => ['2027-02-01', '2027-04-30'],
|     '2nd Term' => ['2027-05-24', '2027-08-20'],
|     '3rd Term' => ['2027-09-13', '2027-12-03'],
|   ],
|
| Only put dates here that come from the published circular.
*/

return [
  'years' => [
    //
  ],

  // Month-day pairs. Starts move to the nearest Monday and ends to the
  // nearest Friday of the chosen year.
  'typical' => [
    '1st Term' => ['02-02', '05-01'],
    '2nd Term' => ['05-25', '08-21'],
    '3rd Term' => ['09-14', '12-04'],
    // Semesters are kept inside one calendar year, matching how
    // academic_year is stored (a single year).
    '1st Semester' => ['01-19', '05-15'],
    '2nd Semester' => ['08-17', '12-11'],
  ],
];
