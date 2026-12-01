<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        Gate::authorize('view-dashboard');

        return view('livewire.dashboard')
            ->layout('components.layouts.app', ['title' => 'Dashboard']);
    }
}
