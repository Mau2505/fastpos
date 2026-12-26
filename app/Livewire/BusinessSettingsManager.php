<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Configuración del Negocio')]
class BusinessSettingsManager extends Component
{
    use WithFileUploads;

    public string $business_name = '';

    public string $currency_symbol = '$';

    public string $currency_code = 'COP';

    public int $total_tables = 12;

    public ?string $current_logo_path = null;

    public $logo = null;

    public ?string $savedMessage = null;

    public function mount()
    {
        if (! Auth::user()?->isAdmin()) {
            session()->flash('pos_alert', 'Solo el Cajero Admin puede acceder a la configuración del negocio.');

            return $this->redirectRoute('pos.tables', navigate: true);
        }

        $settings = BusinessSetting::current();
        $this->business_name = $settings->business_name;
        $this->currency_symbol = $settings->currency_symbol;
        $this->currency_code = $settings->currency_code;
        $this->total_tables = (int) $settings->total_tables;
        $this->current_logo_path = $settings->logo_path;
    }

    public function save(): void
    {
        if (! Auth::user()?->isAdmin()) {
            return;
        }

        $validated = $this->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:100'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'currency_code' => ['required', 'string', 'max:10'],
            'total_tables' => ['required', 'integer', 'min:1', 'max:50'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ], [
            'business_name.required' => 'El nombre del negocio es obligatorio.',
            'total_tables.min' => 'Debe haber al menos 1 mesa.',
            'total_tables.max' => 'El máximo permitido es 50 mesas.',
            'logo.image' => 'El logo debe ser una imagen válida (PNG, JPG, WebP).',
            'logo.max' => 'El logo no debe superar 2 MB.',
        ]);

        $settings = BusinessSetting::first() ?? new BusinessSetting();

        $logoPath = $settings->logo_path;
        if ($this->logo) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->logo->store('logos', 'public');
        }

        $settings->fill([
            'business_name' => trim($validated['business_name']),
            'currency_symbol' => trim($validated['currency_symbol']),
            'currency_code' => strtoupper(trim($validated['currency_code'])),
            'total_tables' => (int) $validated['total_tables'],
            'logo_path' => $logoPath,
        ])->save();

        $this->current_logo_path = $settings->logo_path;
        $this->logo = null;
        $this->savedMessage = 'Configuración de marca blanca actualizada correctamente.';
    }

    public function removeLogo(): void
    {
        if (! Auth::user()?->isAdmin()) {
            return;
        }

        $settings = BusinessSetting::first();
        if ($settings && $settings->logo_path) {
            if (Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $settings->forceFill(['logo_path' => null])->save();
        }

        $this->current_logo_path = null;
        $this->logo = null;
        $this->savedMessage = 'Logo eliminado. Se mostrará el monograma del negocio.';
    }

    public function render()
    {
        return view('livewire.business-settings-manager', [
            'currentLogoUrl' => $this->current_logo_path
                ? Storage::disk('public')->url($this->current_logo_path)
                : null,
        ]);
    }
}
