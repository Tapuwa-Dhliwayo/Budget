<?php

namespace App\Livewire\MiniBudget;

use App\Actions\MiniBudget\BuildRecoveryProgressSummary;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.mini-budget')]
#[Title('Recovery Progress')]
class RecoveryProgress extends Component
{
    public function render()
    {
        return view('livewire.mini-budget.recovery-progress', [
            'subtitle' => 'Show recovery progress without turning money into a game of denial.',
            'summary' => app(BuildRecoveryProgressSummary::class)->handle(),
        ]);
    }
}
