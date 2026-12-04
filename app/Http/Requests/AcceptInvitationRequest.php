<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AcceptInvitationRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  public function rules(): array
  {
    return [
      'first_name' => 'required|string|max:255',
      'last_name' => 'required|string|max:255',
      'password' => 'required|string|min:8',
      'gender' => 'required|in:male,female',
      'phone_number' => 'nullable|string|max:20',
      'date_of_birth' => 'required|date',
      'address' => 'nullable|string|max:500',
    ];
  }
}
