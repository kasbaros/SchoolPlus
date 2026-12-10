<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "Add a person": either an existing teacher record or a staff member typed in by hand. */
class UserStoreRequest extends FormRequest
{
  public function authorize(): bool
  {
    return (bool) $this->user()?->school_id;
  }

  protected function prepareForValidation(): void
  {
    $this->merge([
      'email' => $this->filled('email') ? strtolower(trim($this->input('email'))) : null,
      'name' => $this->filled('name') ? trim(preg_replace('/\s+/', ' ', $this->input('name'))) : null,
    ]);
  }

  public function rules(): array
  {
    $schoolId = $this->user()->school_id;

    return [
      'source' => ['required', Rule::in(['teacher', 'staff'])],
      'teacher_id' => [
        'required_if:source,teacher', 'nullable', 'integer',
        Rule::exists('teachers', 'id')->where('school_id', $schoolId)->where('status', 'active'),
      ],
      'name' => ['required_if:source,staff', 'nullable', 'string', 'max:255'],
      'email' => ['required_if:source,staff', 'nullable', 'email:rfc', 'max:255'],
      'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\s\-\+\(\)]{9,20}$/'],
      'roles' => ['required', 'array', 'min:1'],
      'roles.*' => ['integer', Rule::exists('roles', 'id')->where('school_id', $schoolId)],
      'send_sms' => ['nullable', 'boolean'],
    ];
  }

  public function messages(): array
  {
    return [
      'teacher_id.required_if' => 'Choose the teacher to give an account to.',
      'teacher_id.exists' => 'That teacher is not an active teacher at your school.',
      'name.required_if' => 'Enter their full name.',
      'email.required_if' => 'Enter the email address they will sign in with.',
      'phone_number.regex' => 'Use digits only, for example 0772 123456.',
      'roles.required' => 'Pick at least one role.',
      'roles.*.exists' => 'One of the roles does not belong to your school.',
    ];
  }
}
