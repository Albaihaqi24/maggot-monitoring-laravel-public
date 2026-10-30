<?php

namespace App\Livewire;

use App\Models\Setting;
use App\Services\ManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Settings extends Component
{
    public array $values = [];

    public function mount(): void
    {
        Gate::authorize('manage');
        $this->values = Setting::current()->only(['maggot_price', 'kasgot_price']);
    }

    public function save(ManagementService $service): void
    {
        Gate::authorize('manage');
        $input = $this->values;
        foreach (['maggot_price', 'kasgot_price'] as $key) {
            $input[$key] = str_replace(',', '.', (string) ($input[$key] ?? ''));
        }
        $service->saveSettings(auth()->user(), $input);
        $this->mount();
        session()->flash('status', 'Pengaturan disimpan. Harga baru berlaku untuk panen berikutnya.');
    }

    public function render(): View
    {
        Gate::authorize('manage');

        return view('livewire.settings');
    }
}
