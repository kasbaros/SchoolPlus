<?php

namespace App\Http\Controllers\roles;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class SecurityOfficerController extends Controller
{
  public function assignRole(Request $request, User $user)
  {
    $role = Role::findOrFail($request->role_id);
    $user->roles()->sync([$role->id]);

    return redirect()->back()->with('success', 'Role assigned successfully');
  }
}
