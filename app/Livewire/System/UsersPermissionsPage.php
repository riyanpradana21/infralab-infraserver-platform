<?php

namespace App\Livewire\System;

use App\Models\Role;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Users & Permissions')]
class UsersPermissionsPage extends Component
{
    public function toggleActive(int $id): void
    {
        $user = User::findOrFail($id);
        if ($user->email !== 'admin@infra.local') {
            $user->update(['is_active' => ! $user->is_active]);
        }
    }

    public function render()
    {
        return view('livewire.system.users-permissions-page', [
            'users' => User::with('role')->get(),
            'roles' => Role::with('permissions')->get(),
        ]);
    }
}
