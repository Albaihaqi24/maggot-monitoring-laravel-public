<?php

namespace App\Livewire;

use App\Rules\PasswordBytes;
use App\Services\AuditService;
use App\Support\LocksAuthenticatedIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Profile extends Component
{
    use LocksAuthenticatedIdentity;

    public string $name = '';

    public string $email = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->bindAuthenticatedIdentity();
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function save(AuditService $audit): void
    {
        $this->authorizeAuthenticatedIdentity();
        $user = auth()->user();
        $this->email = mb_strtolower(trim($this->email));
        $data = $this->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)], 'current_password' => [$this->password !== '' || $this->email !== $user->email ? 'required' : 'nullable', 'current_password'], 'password' => ['nullable', 'string', 'min:8', 'confirmed', new PasswordBytes]]);
        DB::transaction(function () use ($user, $data, $audit): void {
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
                $user->remember_token = Str::random(60);
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
            }$user->save();
            $audit->record($user, 'profile.updated', $user);
        });
        session()->regenerate();
        $this->reset('current_password', 'password', 'password_confirmation');
        session()->flash('status', 'Profil diperbarui.');
    }

    public function render(): View
    {
        $this->authorizeAuthenticatedIdentity();

        return view('livewire.profile');
    }
}
