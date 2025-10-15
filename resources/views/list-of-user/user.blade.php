@extends('layouts.admin')

@section('content')
<div id="user-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}">
    <div class="p-6 bg-white shadow rounded-lg">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">
                    All Users
                </h3>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <input type="text" id="search-input" placeholder="Search..."
                    class="w-full sm:w-56 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition duration-200"
                    oninput="searchUsers()">

                <select id="role-filter" onchange="searchUsers()"
                    class="w-full sm:w-48 px-3 py-1.5 text-sm text-gray-500 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 transition duration-200">
                    <option value="">All Roles</option>
                    @if (auth()->user()->role === 'super_admin')
                        <option value="doctor">Doctor</option>
                        
                        <option value="admin">Admin</option>
                        <option value="nurse">Nurse</option>
                        <option value="super_admin">Super Admin</option>
                        
                    @elseif (auth()->user()->role === 'admin')
                        <option value="doctor">Doctor</option>
                        <option value="nurse">Nurse</option>
                        
                        
                    @elseif (auth()->user()->role === 'doctor')
                        <option value="student">Student</option>
                        <option value="nurse">Nurse</option>
                        
                    @elseif (auth()->user()->role === 'nurse')
                        
                    
                    @endif
                </select>
            </div>

            {{-- New User Button - Only for super_admin and admin --}}
            @if (auth()->check() && in_array(auth()->user()->role, ['super_admin', 'admin']))
                <button id="createUserBtn" type="button"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
                    + New User
                </button>
            @endif
        </div>

        <!-- Users Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left border-b">Username</th>
                        <th class="px-4 py-2 text-left border-b">Name</th>
                        <th class="px-4 py-2 text-left border-b">
                            Role
                            
                        </th>
                        <th class="px-4 py-2 text-left border-b text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="user-table-body" class="bg-white">
                    @forelse($users as $user)
                        @php
                            $fullName = ucwords(implode(' ', array_filter([$user->name, $user->middle_name, $user->last_name, $user->suffix])));
                            $role = strtolower($user->role);

                            $roleLabel = match($role) {
                                'doctor' => 'Doctor',
                                'student' => 'Student',
                                'admin' => 'Admin',
                                'super_admin' => 'Super Admin',
                                'nurse' => 'Nurse',
                                default => ucfirst($role),
                            };

                            $roleClasses = match($role) {
                                'doctor' => 'bg-yellow-100 text-yellow-800',
                                'student' => 'bg-blue-100 text-blue-800',
                                'admin' => 'bg-red-100 text-red-800',
                                'super_admin' => 'bg-purple-100 text-purple-800',
                                'nurse' => 'bg-green-100 text-green-800',
                                default => 'bg-gray-100 text-gray-800',
                            };

                            // Define who can view which roles
                            $canView = false;
                            $canEdit = false;
                            $canDelete = false;
                            $currentUserRole = auth()->user()->role;
                            
                            switch ($currentUserRole) {
                                case 'super_admin':
                                    $canView = true; // Super admin can view all users
                                    $canEdit = true;
                                    $canDelete = true;
                                    break;
                                case 'admin':
                                    $canView = in_array($user->role, ['doctor', 'nurse', 'student', 'user']);
                                    $canEdit = in_array($user->role, ['doctor', 'nurse', 'student', 'user']);
                                    $canDelete = false;
                                    break;
                                case 'doctor':
                                    $canView = in_array($user->role, ['nurse', 'student', 'user']);
                                    $canEdit = false;
                                    $canDelete = false;
                                    break;
                                case 'nurse':
                                    $canView = in_array($user->role, ['student', 'user']);
                                    $canEdit = false;
                                    $canDelete = false;
                                    break;
                                default:
                                    $canView = false;
                                    $canEdit = false;
                                    $canDelete = false;
                                    break;
                            }
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 border-b" data-id="{{ $user->id }}">{{ $user->username }}</td>
                            <td class="px-4 py-2 border-b text-blue-600 font-semibold uppercase">{{ $fullName }}</td>
                            <td class="px-4 py-2 border-b" data-role="{{ $role }}">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $roleClasses }}">
                                    {{ $roleLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-2 border-b text-center space-x-3 text-gray-700">
                                {{-- View Button - Available for all authorized roles --}}
                                @if ($canView)
                                    <button type="button" data-id="{{ $user->id }}"
                                        data-username="{{ $user->username }}"
                                        data-name="{{ $user->name }}"
                                        data-middle_name="{{ $user->middle_name }}"
                                        data-last_name="{{ $user->last_name }}"
                                        data-suffix="{{ $user->suffix }}"
                                        data-email="{{ $user->email }}"
                                        data-role="{{ $user->role }}"
                                        data-sex="{{ $user->sex }}"
                                        class="view-user-btn text-green-600 hover:text-green-800 transition"
                                        title="View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                @endif

                                {{-- Edit Button - Only for super_admin and admin --}}
                                @if ($canEdit)
                                    <button type="button" data-id="{{ $user->id }}"
                                        data-name="{{ $user->name }}"
                                        data-middle_name="{{ $user->middle_name }}"
                                        data-last_name="{{ $user->last_name }}"
                                        data-suffix="{{ $user->suffix }}"
                                        data-username="{{ $user->username }}"
                                        data-email="{{ $user->email }}"
                                        data-role="{{ $user->role }}"
                                        data-sex="{{ $user->sex }}"
                                        class="edit-user-btn text-blue-600 hover:text-blue-800 transition"
                                        title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endif

                                <!-- {{-- Delete Button - Only for super_admin --}}
                                @if ($canDelete)
                                    <button type="button" 
                                        data-user-id="{{ $user->id }}"
                                        class="delete-btn text-red-600 hover:text-red-800 transition"
                                        title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif -->

                                <!-- Hidden form for delete -->
                                <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="hidden delete-form" data-user-id="{{ $user->id }}">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr id="no-users-initial">
                            <td colspan="4" class="text-center px-4 py-4 text-gray-500">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="no-results" class="hidden">
                    <td colspan="4" class="text-center px-4 py-4 text-gray-500">
                            No matching users found.
                    </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>    

    {{-- Create User Modal - Only show for super_admin and admin --}}
    @if (in_array(auth()->user()->role, ['super_admin', 'admin']))
    <div id="createUserModal"
        class="hidden fixed inset-0 flex items-center justify-center bg-black/70 backdrop-blur-sm z-50 p-4 overflow-y-auto">

        <div
            class="bg-gray-100 shadow-2xl border border-gray-100 rounded-2xl w-full max-w-5xl transition-all duration-300 max-h-[90vh] overflow-y-auto">
            
            <!-- Header -->
            <div class="p-8 border-b border-gray-100">
                <h3 class="text-2xl font-semibold text-gray-900 mb-2">Create New User</h3>
                <p class="text-gray-600">Please fill in the details for the new user account.</p>
            </div>

            <form id="createUserForm" action="{{ route('users.store') }}" method="POST"
                class="p-8 space-y-6" novalidate>
                @csrf

                <!-- Personal Information Section -->
                <div class="space-y-6">
                    <div class="mb-6">
                        <h4 class="text-lg font-semibold text-slate-800 pb-2 border-b border-slate-200">Personal Information</h4>
                    </div>

                    <!-- Username & Gender -->
                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                Username <span class="text-red-500 ml-1">*</span>
                            </label>
                            <input type="text" name="username" placeholder="Enter username" required
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:border-transparent transition-all duration-300 {{ $errors->has('username') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}" value="{{ old('username') }}">
                            @error('username')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    <div class="space-y-2">
                        <label class="block text-sm font-semibold text-slate-700">Gender</label>
                        <div class="relative">
                            <select name="sex"
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 appearance-none">
                                <option value="" disabled {{ old('sex') ? '' : 'selected' }}>Select gender</option>
                                <option value="Male" {{ old('sex') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ old('sex') == 'Female' ? 'selected' : '' }}>Female</option>
                                <option value="Other" {{ old('sex') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none">
                                <div class="w-4 h-4 border-2 border-slate-400 border-t-transparent rounded-sm rotate-45 transform translate-y-0.5"></div>
                            </div>
                        </div>
                        @error('sex')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    </div>

                    <!-- Name Fields -->
                    <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                First Name <span class="text-red-500 ml-1">*</span>
                            </label>
                            <input type="text" name="name" placeholder="First name" required
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:border-transparent transition-all duration-300 {{ $errors->has('name') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}" style="text-transform: capitalize;" value="{{ old('name') }}">
                            @error('name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">Middle Name</label>
                            <input type="text" name="middle_name" placeholder="Middle name"
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" style="text-transform: capitalize;" value="{{ old('middle_name') }}">
                            @error('middle_name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                Last Name <span class="text-red-500 ml-1">*</span>
                            </label>
                            <input type="text" name="last_name" placeholder="Last name" required
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:border-transparent transition-all duration-300 {{ $errors->has('last_name') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}" style="text-transform: capitalize;" value="{{ old('last_name') }}">
                            @error('last_name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">Suffix</label>
                            <input type="text" name="suffix" placeholder="e.g., Jr., III"
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" value="{{ old('suffix') }}">
                            @error('suffix')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Account Information Section -->
                <div class="space-y-6 pt-6 border-t border-slate-100">
                    <div class="mb-6">
                        <h4 class="text-lg font-semibold text-slate-800 pb-2 border-b border-slate-200">Account Information</h4>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                Email Address <span class="text-red-500 ml-1">*</span>
                            </label>
                            <input type="email" name="email" placeholder="Enter email address" required
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:border-transparent transition-all duration-300 {{ $errors->has('email') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}" value="{{ old('email') }}">
                            @error('email')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                User Role <span class="text-red-500 ml-1">*</span>
                            </label>
                            <div class="relative">
                                <select name="role" required
                                    class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm focus:ring-2 focus:border-transparent transition-all duration-300 appearance-none {{ $errors->has('role') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}">
                                    <option value="" disabled {{ old('role') == '' ? 'selected' : '' }}>Select Role</option>
                                    @if (auth()->user()->role === 'super_admin')
                                        <option value="super_admin" {{ old('role') == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                                        <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                                        <option value="doctor" {{ old('role') == 'doctor' ? 'selected' : '' }}>Doctor</option>
                                        <option value="nurse" {{ old('role') == 'nurse' ? 'selected' : '' }}>Nurse</option>
                                        <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>Student</option>
                                        <option value="user" {{ old('role') == 'user' ? 'selected' : '' }}>User</option>
                                    @elseif (auth()->user()->role === 'admin')
                                        <option value="doctor" {{ old('role') == 'doctor' ? 'selected' : '' }}>Doctor</option>
                                        <option value="nurse" {{ old('role') == 'nurse' ? 'selected' : '' }}>Nurse</option>
                                        <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>Student</option>
                                        <option value="user" {{ old('role') == 'user' ? 'selected' : '' }}>User</option>
                                    @endif
                                </select>
                                <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none">
                                    <div class="w-4 h-4 border-2 border-slate-400 border-t-transparent rounded-sm rotate-45 transform translate-y-0.5"></div>
                                </div>
                            </div>
                            @error('role')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Security Section -->
                <div class="space-y-6 pt-6 border-t border-slate-100">
                    <div class="mb-6">
                        <h4 class="text-lg font-semibold text-slate-800 pb-2 border-b border-slate-200">Security Settings</h4>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                Password <span class="text-red-500 ml-1">*</span>
                            </label>
                            <input type="password" name="password" placeholder="Enter secure password" required minlength="8"
                                class="w-full bg-white border border-slate-200 px-4 py-3.5 rounded-xl text-sm placeholder:text-slate-400 focus:ring-2 focus:border-transparent transition-all duration-300 {{ $errors->has('password') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}">
                            @error('password')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-slate-700">
                                Confirm Password <span class="text-red-500 ml-1">*</span>
                            </label>
                            <input type="password" name="password_confirmation" placeholder="Confirm password" required
                                class="w-full bg-white/80 backdrop-blur-sm border border-slate-200 px-4 py-3.5 rounded-2xl text-sm placeholder:text-slate-400 focus:ring-2 focus:border-transparent transition-all duration-300 hover:bg-white {{ $errors->has('password_confirmation') ? 'border-red-400 focus:ring-red-400 bg-red-50/50' : 'focus:ring-blue-500' }}">
                            @error('password_confirmation')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row justify-end gap-4 pt-8 border-t border-slate-100">
                    <button type="button"
                        class="w-full sm:w-auto px-8 py-3 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl font-medium transition-all duration-300 close-modal">
                        Cancel
                    </button>
                    <button type="button" id="submitCreateUser"
                        class="w-full sm:w-auto px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-all duration-300">
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Edit User Modal - Only show for super_admin and admin --}}
    @if (in_array(auth()->user()->role, ['super_admin', 'admin']))
    <div id="editUserModal" class="hidden fixed inset-0 flex items-center justify-center bg-black bg-opacity-60 z-50 p-3 sm:p-5 overflow-y-auto">
        <div class="bg-white shadow-lg border border-gray-200 w-full max-w-lg sm:max-w-xl md:max-w-2xl lg:max-w-3xl transition-all duration-300 scale-95 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-gray-200 p-5 sticky top-0 bg-white rounded-t-xl">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 flex items-center gap-2">
                        Edit User
                    </h3>
                    <p class="text-sm text-gray-500 mt-1">Update the user's information.</p>
                </div>
            </div>

            <form id="editUserForm" method="POST" class="p-5 space-y-2" novalidate>
                @csrf
                @method('PUT')

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Username <span class="text-red-500">*</span></label>
                        <input type="text" name="username" id="edit-username" placeholder="Enter username"
                            class="w-full border px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:outline-none transition border-gray-300 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                        <input type="text" name="sex" id="edit-sex" placeholder="Enter gender"
                            class="w-full border border-gray-300 px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="edit-name" placeholder="Enter first name"
                            class="w-full border px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:outline-none transition border-gray-300 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                        <input type="text" name="middle_name" id="edit-middle_name" placeholder="Enter middle name"
                            class="w-full border border-gray-300 px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                        <input type="text" name="last_name" id="edit-last_name" placeholder="Enter last name"
                            class="w-full border px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:outline-none transition border-gray-300 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Suffix</label>
                        <input type="text" name="suffix" id="edit-suffix" placeholder="e.g., Jr., III"
                            class="w-full border border-gray-300 px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" id="edit-email" placeholder="Enter email address"
                            class="w-full border px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:outline-none transition border-gray-300 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Role <span class="text-red-500">*</span></label>
                        <select name="role" id="edit-role"
                            class="w-full border px-3 py-2.5 rounded-md text-sm focus:ring-2 focus:outline-none focus:border-transparent transition border-gray-300 focus:ring-blue-500">
                            <option value="" disabled>Select Role</option>
                            @if (auth()->user()->role === 'super_admin')
                                <option value="super_admin">Super Admin</option>
                                <option value="admin">Admin</option>
                                <option value="doctor">Doctor</option>
                                <option value="nurse">Nurse</option>
                                <option value="student">Student</option>
                                <option value="user">User</option>
                            @elseif (auth()->user()->role === 'admin')
                                <option value="doctor">Doctor</option>
                                <option value="nurse">Nurse</option>
                                <option value="student">Student</option>
                                <option value="user">User</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                        <input type="password" name="password" id="edit-password" placeholder="Leave blank to keep current password" minlength="8"
                            class="w-full border px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:outline-none transition border-gray-300 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                        <input type="password" name="password_confirmation" id="edit-password_confirmation" placeholder="Confirm new password"
                            class="w-full border px-3 py-2.5 rounded-md text-sm placeholder:text-gray-400 focus:ring-2 focus:outline-none transition border-gray-300 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="button" class="w-full sm:w-auto px-8 py-2.5 text-sm text-gray rounded-full font-medium hover:bg-gray-300 transition close-edit-modal">
                        Cancel
                    </button>
                    <button type="button" id="submitEditUser" class="w-full sm:w-auto px-8 py-2.5 bg-blue-600 text-white text-sm rounded-full font-medium hover:bg-blue-700 transition">
                        Update
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- View User Modal - Available for all roles (super_admin, admin, doctor, nurse) --}}
    <div id="viewUserModal" class="hidden fixed inset-0 flex items-center justify-center bg-black bg-opacity-60 z-50 p-3 sm:p-5 overflow-y-auto">
        <div class="bg-white shadow-lg border border-gray-200 w-full max-w-lg sm:max-w-xl md:max-w-2xl lg:max-w-3xl transition-all duration-300 scale-95 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-gray-200 p-5 sticky top-0 bg-white rounded-t-xl">
                <div>
                    <h3 id="view-user-name-title" class="text-lg font-medium text-gray-900 flex items-center gap-2">
                        </h3>
                    <p class="text-sm text-gray-500 mt-1">Detailed information about the user.</p>
                </div>
                <button type="button" class="text-gray-400 hover:text-gray-600 transition duration-150 close-view-modal">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                        <p id="view-username" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                        <p id="view-sex" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                        <p id="view-name" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                        <p id="view-middle_name" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                        <p id="view-last_name" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Suffix</label>
                        <p id="view-suffix" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <p id="view-email" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                        <p id="view-role" class="w-full bg-gray-100 px-3 py-2.5 rounded-md text-sm text-gray-800"></p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4 border-t border-gray-100 p-5">
                <button type="button" class="w-full sm:w-auto px-8 py-2.5 text-sm text-gray rounded-full font-medium hover:bg-gray-300 transition close-view-modal">
                    Close
                </button>
            </div>
        </div>
    </div>

{{-- JavaScript Section - Always loaded regardless of role --}}
<script>
    // Fixed Delete functionality
    document.addEventListener('DOMContentLoaded', function () {
        // Delete functionality - Always available
        const deleteButtons = document.querySelectorAll('.delete-btn');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function (event) {
                event.preventDefault(); // Prevent any default behavior
                
                // Get the user ID from the button's data attribute
                const userId = event.currentTarget.getAttribute('data-user-id');
                
                // Find the corresponding form using the user ID
                const form = document.querySelector(`.delete-form[data-user-id="${userId}"]`);
                
                if (form) {
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "You won't be able to revert this!",
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                } else {
                    console.error('Delete form not found for user ID:', userId);
                }
            });
        });


        // Show create modal if there are validation errors
        @if($errors->any())
            const createUserModal = document.getElementById('createUserModal');
            if (createUserModal) {
                createUserModal.classList.remove('hidden');
                createUserModal.classList.add('flex');
            }
        @endif

        // Get current user role for conditional functionality
        const currentUserRole = '{{ auth()->user()->role }}';

        // --- VIEW MODAL LOGIC - Always available for all roles ---
        const viewUserBtns = document.querySelectorAll('.view-user-btn');
        const viewUserModal = document.getElementById('viewUserModal');
        const closeViewModalBtns = viewUserModal ? viewUserModal.querySelectorAll('.close-view-modal') : [];

        if (viewUserBtns.length > 0 && viewUserModal) {
            viewUserBtns.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    const username = e.currentTarget.getAttribute('data-username');
                    const name = e.currentTarget.getAttribute('data-name');
                    const middleName = e.currentTarget.getAttribute('data-middle_name');
                    const lastName = e.currentTarget.getAttribute('data-last_name');
                    const suffix = e.currentTarget.getAttribute('data-suffix');
                    const email = e.currentTarget.getAttribute('data-email');
                    const role = e.currentTarget.getAttribute('data-role');
                    const sex = e.currentTarget.getAttribute('data-sex');

                    // Populate the view modal fields
                    document.getElementById('view-user-name-title').textContent = `${name} ${middleName ? middleName + ' ' : ''}${lastName} ${suffix ? suffix : ''}`;
                    document.getElementById('view-username').textContent = username;
                    document.getElementById('view-sex').textContent = sex || 'N/A';
                    document.getElementById('view-name').textContent = name;
                    document.getElementById('view-middle_name').textContent = middleName || 'N/A';
                    document.getElementById('view-last_name').textContent = lastName;
                    document.getElementById('view-suffix').textContent = suffix || 'N/A';
                    document.getElementById('view-email').textContent = email;
                    document.getElementById('view-role').textContent = role;

                    // Show the modal
                    viewUserModal.classList.remove('hidden');
                    viewUserModal.classList.add('flex');
                });
            });

            closeViewModalBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    viewUserModal.classList.add('hidden');
                    viewUserModal.classList.remove('flex');
                });
            });

            viewUserModal.addEventListener('click', e => {
                if (e.target === viewUserModal) {
                    viewUserModal.classList.add('hidden');
                    viewUserModal.classList.remove('flex');
                }
            });
        }

        // --- CREATE AND EDIT MODAL LOGIC - Only for super_admin and admin ---
        if (currentUserRole === 'super_admin' || currentUserRole === 'admin') {
            const createUserModal = document.getElementById('createUserModal');
            const editUserModal = document.getElementById('editUserModal');
            const createUserBtn = document.getElementById('createUserBtn');

            if (createUserModal && createUserBtn) {
                const closeModalBtns = createUserModal.querySelectorAll('.close-modal');
                const submitCreateBtn = document.getElementById('submitCreateUser');
                const createForm = document.getElementById('createUserForm');
                const requiredCreateFields = createForm.querySelectorAll('[required]');

                // --- CREATE MODAL LOGIC ---
                createUserBtn.addEventListener('click', () => {
                    createUserModal.classList.remove('hidden');
                    createUserModal.classList.add('flex');
                });

                function resetCreateForm() {
                    createForm.reset();
                    requiredCreateFields.forEach(field => {
                        field.classList.remove('border-red-500', 'focus:ring-red-500');
                        field.classList.add('border-gray-300', 'focus:ring-blue-500');
                        const errorEl = field.parentElement.querySelector('.error-message');
                        if (errorEl) errorEl.remove();
                    });
                }

                function validateCreateFields() {
                    let isValid = true;
                    let firstInvalid = null;
                    requiredCreateFields.forEach(field => {
                        let errorEl = field.parentElement.querySelector('.error-message');
                        if (!errorEl) {
                            errorEl = document.createElement('span');
                            errorEl.className = 'error-message text-red-500 text-sm mt-1 block';
                            field.parentElement.appendChild(errorEl);
                        }
                        if (!field.value.trim()) {
                            field.classList.add('border-red-500', 'focus:ring-red-500');
                            field.classList.remove('border-gray-300', 'focus:ring-blue-500');
                            errorEl.textContent = 'This field is required.';
                            if (!firstInvalid) firstInvalid = field;
                            isValid = false;
                        } else {
                            field.classList.remove('border-red-500', 'focus:ring-red-500');
                            field.classList.add('border-gray-300', 'focus:ring-blue-500');
                            errorEl.textContent = '';
                        }
                    });

                    const password = createForm.querySelector('[name="password"]');
                    const passwordConfirmation = createForm.querySelector('[name="password_confirmation"]');
                    if (password.value !== passwordConfirmation.value) {
                        isValid = false;
                        passwordConfirmation.classList.add('border-red-500', 'focus:ring-red-500');
                        passwordConfirmation.classList.remove('border-gray-300', 'focus:ring-blue-500');
                        let errorEl = passwordConfirmation.parentElement.querySelector('.error-message');
                        if (!errorEl) {
                            errorEl = document.createElement('span');
                            errorEl.className = 'error-message text-red-500 text-sm mt-1 block';
                            passwordConfirmation.parentElement.appendChild(errorEl);
                        }
                        errorEl.textContent = 'Passwords do not match.';
                        if (!firstInvalid) firstInvalid = passwordConfirmation;
                    }

                    if (firstInvalid) firstInvalid.focus();
                    return isValid;
                }

                closeModalBtns.forEach(btn => {
                    btn.addEventListener('click', () => {
                        createUserModal.classList.add('hidden');
                        createUserModal.classList.remove('flex');
                        resetCreateForm();
                    });
                });

                createUserModal.addEventListener('click', e => {
                    if (e.target === createUserModal) {
                        createUserModal.classList.add('hidden');
                        createUserModal.classList.remove('flex');
                        resetCreateForm();
                    }
                });

                submitCreateBtn.addEventListener('click', function () {
                    if (!validateCreateFields()) return;

                    Swal.fire({
                        text: "Please confirm you want to create this user.",
                        showCancelButton: true,
                        confirmButtonColor: '#3b82f6',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            createForm.submit();
                        }
                    });
                });
            }

            // --- EDIT MODAL LOGIC ---
            if (editUserModal) {
                const editUserBtns = document.querySelectorAll('.edit-user-btn');
                const editFormAction = "{{ route('users.update', ':id') }}";
                const closeEditModalBtns = editUserModal.querySelectorAll('.close-edit-modal');
                const submitEditBtn = document.getElementById('submitEditUser');
                const editForm = document.getElementById('editUserForm');
                const requiredEditFields = editForm.querySelectorAll('[required]');
                
                // Store original values when the modal opens
                let originalUserValues = {};

                editUserBtns.forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        const userId = e.currentTarget.getAttribute('data-id');
                        const username = e.currentTarget.getAttribute('data-username');
                        const name = e.currentTarget.getAttribute('data-name');
                        const middleName = e.currentTarget.getAttribute('data-middle_name');
                        const lastName = e.currentTarget.getAttribute('data-last_name');
                        const suffix = e.currentTarget.getAttribute('data-suffix');
                        const email = e.currentTarget.getAttribute('data-email');
                        const role = e.currentTarget.getAttribute('data-role');
                        const sex = e.currentTarget.getAttribute('data-sex');

                        // Store original values in an object when the modal opens
                        originalUserValues = {
                            username: username,
                            sex: sex,
                            name: name,
                            middle_name: middleName,
                            last_name: lastName,
                            suffix: suffix,
                            email: email,
                            role: role
                        };

                        // Populate the edit form
                        document.getElementById('edit-username').value = username;
                        document.getElementById('edit-sex').value = sex;
                        document.getElementById('edit-name').value = name;
                        document.getElementById('edit-middle_name').value = middleName;
                        document.getElementById('edit-last_name').value = lastName;
                        document.getElementById('edit-suffix').value = suffix;
                        document.getElementById('edit-email').value = email;
                        document.getElementById('edit-role').value = role;
                        
                        // Set the form action to the correct update route
                        editForm.action = editFormAction.replace(':id', userId);

                        // Show the modal
                        editUserModal.classList.remove('hidden');
                        editUserModal.classList.add('flex');
                    });
                });
                
                function resetEditForm() {
                    editForm.reset();
                    requiredEditFields.forEach(field => {
                        field.classList.remove('border-red-500', 'focus:ring-red-500');
                        field.classList.add('border-gray-300', 'focus:ring-blue-500');
                        const errorEl = field.parentElement.querySelector('.error-message');
                        if (errorEl) errorEl.remove();
                    });
                }
                
                closeEditModalBtns.forEach(btn => {
                    btn.addEventListener('click', () => {
                        editUserModal.classList.add('hidden');
                        editUserModal.classList.remove('flex');
                        resetEditForm();
                    });
                });
                
                editUserModal.addEventListener('click', e => {
                    if (e.target === editUserModal) {
                        editUserModal.classList.add('hidden');
                        editUserModal.classList.remove('flex');
                        resetEditForm();
                    }
                });

                submitEditBtn.addEventListener('click', function () {
                    let isValid = true;
                    let firstInvalid = null;
                    
                    // Get the current form values
                    const currentValues = {
                        username: document.getElementById('edit-username').value,
                        sex: document.getElementById('edit-sex').value,
                        name: document.getElementById('edit-name').value,
                        middle_name: document.getElementById('edit-middle_name').value,
                        last_name: document.getElementById('edit-last_name').value,
                        suffix: document.getElementById('edit-suffix').value,
                        email: document.getElementById('edit-email').value,
                        role: document.getElementById('edit-role').value
                    };
                    const newPassword = document.getElementById('edit-password').value;

                    // Check if any fields have changed
                    let hasChanges = Object.keys(originalUserValues).some(key => {
                        return originalUserValues[key] != currentValues[key];
                    });

                    if (newPassword.trim() !== '') {
                        hasChanges = true;
                    }
                
                    if (!hasChanges) {
                        Swal.fire({
                            icon: 'info',
                            title: 'No Changes Detected',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500
                        });
                        return;
                    }

                    // Re-validate required fields for the edit form
                    requiredEditFields.forEach(field => {
                        let errorEl = field.parentElement.querySelector('.error-message');
                        if (!errorEl) {
                            errorEl = document.createElement('span');
                            errorEl.className = 'error-message text-red-500 text-sm mt-1 block';
                            field.parentElement.appendChild(errorEl);
                        }
                        if (!field.value.trim()) {
                            field.classList.add('border-red-500', 'focus:ring-red-500');
                            field.classList.remove('border-gray-300', 'focus:ring-blue-500');
                            errorEl.textContent = 'This field is required.';
                            if (!firstInvalid) firstInvalid = field;
                            isValid = false;
                        } else {
                            field.classList.remove('border-red-500', 'focus:ring-red-500');
                            field.classList.add('border-gray-300', 'focus:ring-blue-500');
                            errorEl.textContent = '';
                        }
                    });
                    
                    // Password confirmation check for edit form (only if new password is provided)
                    const newPasswordConfirmation = document.getElementById('edit-password_confirmation');
                    if (newPassword && newPassword !== newPasswordConfirmation.value) {
                        isValid = false;
                        newPasswordConfirmation.classList.add('border-red-500', 'focus:ring-red-500');
                        newPasswordConfirmation.classList.remove('border-gray-300', 'focus:ring-blue-500');
                        let errorEl = newPasswordConfirmation.parentElement.querySelector('.error-message');
                        if (!errorEl) {
                            errorEl = document.createElement('span');
                            errorEl.className = 'error-message text-red-500 text-sm mt-1 block';
                            newPasswordConfirmation.parentElement.appendChild(errorEl);
                        }
                        errorEl.textContent = 'Passwords do not match.';
                        if (!firstInvalid) firstInvalid = newPasswordConfirmation;
                    }
                    
                    if (!isValid) {
                        if (firstInvalid) firstInvalid.focus();
                        return;
                    }
                    
                    Swal.fire({
                        text: "Are you sure you want to save these changes?",
                        showCancelButton: true,
                        confirmButtonColor: '#3b82f6',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            editForm.submit();
                        }
                    });
                });
            }
        }

        // --- GENERAL LOGIC ---
        const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true,
        showClass: {
            popup: 'animate__animated animate__fadeInDown animate__faster'
        },
        hideClass: {
            popup: 'animate__animated animate__fadeOutUp animate__faster'
        }
    });

    // Use the mixin for your success alert
    @if(session('success'))
        Toast.fire({
            icon: 'success',
            title: "{{ session('success') }}"
        });
    @endif

        // Escape key functionality for all modals
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                // Close create modal if open
                const createUserModal = document.getElementById('createUserModal');
                if (createUserModal && !createUserModal.classList.contains('hidden')) {
                    createUserModal.classList.add('hidden');
                    createUserModal.classList.remove('flex');
                }
                
                // Close edit modal if open
                const editUserModal = document.getElementById('editUserModal');
                if (editUserModal && !editUserModal.classList.contains('hidden')) {
                    editUserModal.classList.add('hidden');
                    editUserModal.classList.remove('flex');
                }
                
                // Close view modal if open
                const viewUserModal = document.getElementById('viewUserModal');
                if (viewUserModal && !viewUserModal.classList.contains('hidden')) {
                    viewUserModal.classList.add('hidden');
                    viewUserModal.classList.remove('flex');
                }
            }
        });
    });

    // Search functionality - Always available
    let debounceTimeout;
    function searchUsers() {
        clearTimeout(debounceTimeout);
        debounceTimeout = setTimeout(() => {
            const searchInput = document.getElementById("search-input").value.trim().toLowerCase();
            const selectedRole = document.getElementById("role-filter").value.toLowerCase();
            const tbody = document.getElementById("user-table-body");
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;
            rows.forEach(row => {
                if (row.id === "no-results" || row.id === "no-users-initial") return;
                const username = row.querySelector("td:nth-child(1)")?.textContent.toLowerCase() || "";
                const name = row.querySelector("td:nth-child(2)")?.textContent.toLowerCase() || "";
                const role = row.querySelector("td:nth-child(3)")?.getAttribute("data-role") || "";
                const matchesSearch = username.includes(searchInput) || name.includes(searchInput);
                const matchesRole = !selectedRole || role === selectedRole;
                const shouldShow = matchesSearch && matchesRole;
                row.style.display = shouldShow ? "" : "none";
                if (shouldShow) hasResults = true;
            });
            const noResultsRow = document.getElementById("no-results");
            if (!hasResults) {
                if (!noResultsRow) {
                    const tr = document.createElement("tr");
                    tr.id = "no-results";
                    tr.innerHTML = `<td colspan="4" class="text-center px-4 py-4 text-sm text-gray-500">No matching users found.</td>`;
                    tbody.appendChild(tr);
                } else {
                    noResultsRow.style.display = "";
                }
            } else if (noResultsRow) {
                noResultsRow.style.display = "none";
            }
            const noUsersInitialRow = document.getElementById("no-users-initial");
            if (noUsersInitialRow) {
                noUsersInitialRow.style.display = "none";
            }
        }, 200);
    }
</script>
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

    const reportContainer = document.getElementById("user-container");
    const moduleKey = '{{ request()->get("moduleKey", "list-of-user.user") }}'; // Get the actual module name
    let inactivityTimer;

    function lockModule() {
        reportContainer.classList.add("blur-sm", "pointer-events-none");

        Swal.fire({
            title: "Enter Password to Access!",
            input: "password",
            inputPlaceholder: "Your account password",
            inputAttributes: { autocapitalize: "off", required: "true" },
            allowOutsideClick: false,
            allowEscapeKey: false,
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            confirmButtonText: "Unlock",
            cancelButtonText: "Cancel",
            preConfirm: (password) => {
                return fetch("{{ route('module.unlock', 'student') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({ password })
                })
                .then(response => {
                    if (!response.ok) throw new Error("Wrong password");
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage("Invalid password");
                });
            }
        }).then((result) => {
            if (result.isConfirmed) {
                reportContainer.classList.remove("blur-sm", "pointer-events-none");
                sessionStorage.setItem(`unlocked_${moduleKey}`, 'true');
                resetInactivityTimer();
            } else if (result.isDismissed) {
                window.location.href = "{{ route('admin.dashboard') }}";
            }
        });
    }

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(() => {
            sessionStorage.removeItem(`unlocked_${moduleKey}`);
            lockModule();
        }, 5000); // lock after 5 sec inactivity
    }

    // If module is already unlocked in this session, skip password
    if (sessionStorage.getItem(`unlocked_${moduleKey}`) === 'true') {
        reportContainer.classList.remove("blur-sm", "pointer-events-none");
        resetInactivityTimer();
    } else {
        lockModule();
    }

    // Reset inactivity timer on user activity inside the module
    reportContainer.addEventListener("mousemove", resetInactivityTimer);
    reportContainer.addEventListener("click", resetInactivityTimer);
    reportContainer.addEventListener("keypress", resetInactivityTimer);

});
</script>
@endif
@endsection