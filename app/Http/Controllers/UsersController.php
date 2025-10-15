<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = User::query()
            ->where('role', '!=', 'student'); // 🔹 always hide students

        // Apply role-based filtering
        switch ($user->role) {
            case 'super_admin':
                // Super admin can see all (except students, already excluded)
                break;
            case 'admin':
                $query->whereIn('role', ['doctor', 'nurse']);
                break;
            case 'doctor':
                $query->whereIn('role', ['nurse']);
                break;
            case 'nurse':
                $query->whereIn('role', ['user']);
                break;
            default:
                $query->whereIn('role', []);
                break;
        }

        $users = $query->latest()->get();

        return view('list-of-user.user', compact('users'));
    }


    public function store(Request $request)
    {
        // Validate the request with proper role validation
        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users',
            'name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'suffix' => 'nullable|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => [
                'required',
                'string',
                Rule::in($this->getAllowedRoles())
            ],
            'sex' => 'nullable|string|max:10',
        ], [
            'username.required' => 'The username is required.',
            'username.unique' => 'This username is already taken. Please choose a different one.',
            'name.required' => 'The first name is required.',
            'last_name.required' => 'The last name is required.',
            'email.required' => 'The email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already registered. Please use a different one.',
            'password.required' => 'A password is required.',
            'password.min' => 'The password must be at least 8 characters long.',
            'password.confirmed' => 'The password confirmation does not match.',
            'role.required' => 'The user role is required.',
            'role.in' => 'The selected role is invalid.',
        ]);

        // Hash the password
        $validated['password'] = Hash::make($validated['password']);
        
        // Create the user - make sure the role is explicitly set
        $user = User::create($validated);

        return redirect()->back()->with('success', 'User created successfully!');
    }

    /**
     * Get allowed roles based on current user's role
     */
    private function getAllowedRoles()
    {
        $currentUserRole = auth()->user()->role;
        
        switch ($currentUserRole) {
            case 'super_admin':
                return ['super_admin', 'admin', 'doctor', 'nurse', 'student', 'user'];
            case 'admin':
                return ['doctor', 'nurse', 'student', 'user'];
            case 'doctor':
                return ['student', 'nurse', 'user'];
            case 'nurse':
                return ['student', 'user'];
            default:
                return ['user']; // Fallback
        }
    }

    /**
     * Update the specified user in the database.
     */
    public function update(Request $request, User $user)
    {
        $rules = [
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => [
                'required',
                'string',
                Rule::in($this->getAllowedRoles())
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'sex' => ['nullable', 'string', 'max:10'],
        ];

        $validatedData = $request->validate($rules);

        // Get all validated data except password fields
        $userData = $request->except(['password', 'password_confirmation']);

        // Check if any data has actually been changed
        $hasChanges = false;
        foreach ($userData as $key => $value) {
            if ($user->$key != $value) {
                $hasChanges = true;
                break;
            }
        }

        // Conditionally add the password to the update array
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->input('password'));
            $hasChanges = true;
        }

        if (!$hasChanges) {
            return redirect()->route('users.index')->with('warning', 'No changes were made.');
        }

        $user->update($userData);

        return redirect()->route('users.index')->with('success', 'User updated successfully!');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}