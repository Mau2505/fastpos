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

    public string $address = '';

    public string $phone = '';

    public string $tax_id = '';

    public string $ticket_footer = '¡Gracias por su compra!';

    public string $ticket_width = '80mm';

    public string $currency_symbol = '$';

    public string $currency_code = 'COP';

    public int $total_tables = 12;

    public ?string $current_logo_path = null;

    public $logo = null;

    public ?string $savedMessage = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $settings = BusinessSetting::current();
        $this->business_name = (string) ($settings->business_name ?? 'FastPOS');
        $this->address = (string) ($settings->address ?? '');
        $this->phone = (string) ($settings->phone ?? '');
        $this->tax_id = (string) ($settings->tax_id ?? '');
        $this->ticket_footer = (string) ($settings->ticket_footer ?? '¡Gracias por su compra!');
        $this->ticket_width = in_array($settings->ticket_width, ['58mm', '80mm'], true)
            ? $settings->ticket_width
            : '80mm';
        $this->currency_symbol = (string) ($settings->currency_symbol ?? '$');
        $this->currency_code = (string) ($settings->currency_code ?? 'COP');
        $this->total_tables = (int) ($settings->total_tables ?? 10);
        $this->current_logo_path = $settings->logo_path;
    }

    public function save(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $validated = $this->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'ticket_footer' => ['nullable', 'string', 'max:255'],
            'ticket_width' => ['required', 'in:58mm,80mm'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'currency_code' => ['required', 'string', 'max:10'],
            'total_tables' => ['required', 'integer', 'min:1', 'max:50'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ], [
            'business_name.required' => 'El nombre del negocio es obligatorio.',
            'ticket_width.in' => 'El ancho del ticket debe ser 58mm u 80mm.',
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
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'tax_id' => trim((string) ($validated['tax_id'] ?? '')) ?: null,
            'ticket_footer' => trim((string) ($validated['ticket_footer'] ?? '')) ?: null,
            'ticket_width' => $validated['ticket_width'],
            'currency_symbol' => trim($validated['currency_symbol']),
            'currency_code' => strtoupper(trim($validated['currency_code'])),
            'total_tables' => (int) $validated['total_tables'],
            'logo_path' => $logoPath,
        ])->save();

        BusinessSetting::clearCache();

        $this->current_logo_path = $settings->logo_path;
        $this->logo = null;
        $this->savedMessage = 'Configuración del negocio actualizada correctamente.';
    }

    public function removeLogo(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $settings = BusinessSetting::first();
        if ($settings && $settings->logo_path) {
            if (Storage::disk('public')->exists($settings->logo_path)) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $settings->forceFill(['logo_path' => null])->save();
            BusinessSetting::clearCache();
        }

        $this->current_logo_path = null;
        $this->logo = null;
        $this->savedMessage = 'Logo personalizado eliminado. Se restauró el emblema predeterminado.';
    }

    public function render()
    {
        $settings = BusinessSetting::current();

        return view('livewire.business-settings-manager', [
            'currentLogoUrl' => $settings->logoUrl(),
            'hasCustomLogo' => $settings->hasCustomLogo(),
        ]);
    }
}
