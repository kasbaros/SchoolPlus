<?php

/*
|--------------------------------------------------------------------------
| Support, contact and legal facts
|--------------------------------------------------------------------------
| Shown on the Help Center, Contact, Privacy and Terms pages (footer links).
| A value left as null shows a marked placeholder on the page, so nothing
| is ever made up. Fill these in once the real facts are confirmed.
*/

return [
  // The company behind SchoolPlus (same name as the footer credit).
  'company' => env('SUPPORT_COMPANY', 'FutureLink Technologies'),

  // The address the app already sends mail from (MAIL_FROM_ADDRESS).
  'email' => env('SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS')),

  'phone' => env('SUPPORT_PHONE'),            // e.g. a support line
  'whatsapp' => env('SUPPORT_WHATSAPP'),      // optional
  'hours' => env('SUPPORT_HOURS'),            // e.g. "Mon–Fri, 8:00–17:00 EAT"
  'address' => env('SUPPORT_ADDRESS'),        // postal or office address
  'website' => env('SUPPORT_WEBSITE'),        // company website URL

  // Legal pages: date the text was last reviewed, and the governing law.
  'legal_updated' => env('LEGAL_UPDATED'),
  'governing_law' => env('LEGAL_GOVERNING_LAW'),
];
