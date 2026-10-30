<?php

namespace App\Livewire\Forms;

use App\Support\Clock;
use App\Support\OperationRules;
use Livewire\Form;

/** Field browser hanya data operasional; identitas diambil service dari session. */
class OperationForm extends Form
{
    public string $kind = 'waste';

    public string $type = '';

    public string $weight_kg = '';

    public string $batch_id = '';

    public string $waste_intake_log_id = '';

    public string $task_id = '';

    public string $maggot_kg = '0';

    public string $kasgot_kg = '0';

    public bool $final_harvest = false;

    public string $severity = 'medium';

    public string $description = '';

    public string $occurred_at = '';

    protected function rules(): array
    {
        return OperationRules::for($this->kind);
    }

    public function normalized(): array
    {
        foreach (['weight_kg', 'maggot_kg', 'kasgot_kg'] as $key) {
            $this->$key = str_replace(',', '.', trim($this->$key));
        }

        return $this->validate();
    }

    public function freshFor(string $kind): void
    {
        $this->reset();
        $this->kind = $kind;
        $this->occurred_at = Clock::inputNow();
    }
}
