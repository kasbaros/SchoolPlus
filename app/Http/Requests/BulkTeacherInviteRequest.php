<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkTeacherInviteRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  public function rules(): array
  {
    return [
      'teacher_ids' => 'required|array|min:1',
      'teacher_ids.*' => 'exists:teachers,id'
    ];
  }
}
