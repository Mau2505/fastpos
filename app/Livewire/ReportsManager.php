<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\CashMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\MenuIcon;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.app')]
#[Title('Reportes y Respaldos')]
class ReportsManager extends Component
{
    public string $preset = 'today';

    public string $startDate = '';

    public string $endDate = '';

    public function mount()
    {
        if (! Auth::user()?->isAdmin()) {
            session()->flash('pos_alert', 'Solo el administrador puede acceder a Reportes Gerenciales y Respaldos.');

            return $this->redirectRoute('pos.tables', navigate: true);
        }

        $this->applyPreset('today');
    }

    public function setPreset(string $preset): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        if (! in_array($preset, ['today', 'yesterday', 'week', 'month', 'custom'], true)) {
            return;
        }

        $this->applyPreset($preset);
    }

    protected function applyPreset(string $preset): void
    {
        $this->preset = $preset;
        $today = today();

        match ($preset) {
            'today' => [
                $this->startDate = $today->toDateString(),
                $this->endDate = $today->toDateString(),
            ],
            'yesterday' => [
                $this->startDate = $today->copy()->subDay()->toDateString(),
                $this->endDate = $today->copy()->subDay()->toDateString(),
            ],
            'week' => [
                $this->startDate = $today->copy()->subDays(6)->toDateString(),
                $this->endDate = $today->toDateString(),
            ],
            'month' => [
                $this->startDate = $today->copy()->startOfMonth()->toDateString(),
                $this->endDate = $today->toDateString(),
            ],
            default => [
                $this->startDate = $this->startDate !== '' ? $this->startDate : $today->toDateString(),
                $this->endDate = $this->endDate !== '' ? $this->endDate : $today->toDateString(),
            ],
        };
    }

    public function updatedStartDate(): void
    {
        $this->preset = 'custom';
        $this->normalizeCustomRange();
    }

    public function updatedEndDate(): void
    {
        $this->preset = 'custom';
        $this->normalizeCustomRange();
    }

    protected function normalizeCustomRange(): void
    {
        try {
            $start = Carbon::parse($this->startDate)->startOfDay();
        } catch (\Throwable) {
            $start = today()->startOfDay();
            $this->startDate = $start->toDateString();
        }

        try {
            $end = Carbon::parse($this->endDate)->endOfDay();
        } catch (\Throwable) {
            $end = today()->endOfDay();
            $this->endDate = $end->toDateString();
        }

        if ($start->gt($end)) {
            $this->endDate = $start->toDateString();
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function resolveDateRange(): array
    {
        try {
            $from = Carbon::parse($this->startDate ?: today()->toDateString())->startOfDay();
        } catch (\Throwable) {
            $from = today()->startOfDay();
        }

        try {
            $to = Carbon::parse($this->endDate ?: today()->toDateString())->endOfDay();
        } catch (\Throwable) {
            $to = today()->endOfDay();
        }

        if ($from->gt($to)) {
            $to = $from->copy()->endOfDay();
        }

        return [$from, $to];
    }

    protected function queryPaidOrdersInRange(Carbon $from, Carbon $to): Collection
    {
        return Order::query()
            ->where('status', 'paid')
            ->where(function ($q) use ($from, $to): void {
                $q->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($q2) use ($from, $to): void {
                        $q2->whereNull('paid_at')
                            ->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->with('user:id,name')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();
    }

    public function exportSalesCsv(): StreamedResponse
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403);
        }

        [$from, $to] = $this->resolveDateRange();
        $paidOrders = $this->queryPaidOrdersInRange($from, $to);
        $filename = 'ventas-fastpos-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($paidOrders): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para compatibilidad directa con Microsoft Excel (tildes y ñ)
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Fecha/Hora',
                '# Orden',
                'Mesa/Tipo',
                'Metodo Pago',
                'Referencia (6 digitos)',
                'Monto',
                'Cajero',
            ]);

            foreach ($paidOrders as $order) {
                $paidAt = ($order->paid_at ?? $order->created_at)?->format('Y-m-d H:i') ?? '';
                $method = $order->payment_method === 'mixto'
                    ? 'Pago Mixto'
                    : ($order->payment_method ?: 'Efectivo');

                fputcsv($handle, [
                    $paidAt,
                    "#{$order->id}",
                    $order->table_name,
                    $method,
                    (string) ($order->reference ?? ''),
                    number_format((float) $order->total, 2, '.', ''),
                    $order->user?->name ?? 'Sistema',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  Collection<int, Order>  $paidOrders
     * @return array<int, array{method: string, icon: string, count: int, amount: float, percentage: float}>
     */
    protected function buildPaymentBreakdown(Collection $paidOrders, float $grossSales): array
    {
        $buckets = [
            'Efectivo' => ['count' => 0, 'amount' => 0.0],
            'Nequi' => ['count' => 0, 'amount' => 0.0],
            'Daviplata' => ['count' => 0, 'amount' => 0.0],
            'Datáfono' => ['count' => 0, 'amount' => 0.0],
        ];

        $canonicalLabel = static function (string $raw): string {
            $clean = mb_strtolower(trim($raw));
            $clean = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $clean);

            return match (true) {
                str_contains($clean, 'efectivo') || $clean === 'cash' => 'Efectivo',
                str_contains($clean, 'nequi') => 'Nequi',
                str_contains($clean, 'daviplata') => 'Daviplata',
                str_contains($clean, 'datafono') || str_contains($clean, 'tarjeta') || $clean === 'card' => 'Datáfono',
                default => trim($raw) !== '' ? trim($raw) : 'Efectivo',
            };
        };

        foreach ($paidOrders as $order) {
            $rawMethod = (string) ($order->payment_method ?? 'Efectivo');
            $isMixed = in_array(mb_strtolower(trim($rawMethod)), ['pago mixto', 'mixto'], true);

            if ($isMixed && ! empty($order->payment_details['splits']) && is_array($order->payment_details['splits'])) {
                $change = (float) ($order->payment_details['change'] ?? 0);
                foreach ($order->payment_details['splits'] as $split) {
                    if (! is_array($split) || ! isset($split['method'], $split['amount'])) {
                        continue;
                    }
                    $label = $canonicalLabel((string) $split['method']);
                    $amt = (float) $split['amount'];
                    if ($label === 'Efectivo' && $change > 0) {
                        $amt = max(0.0, $amt - $change);
                        $change = 0.0;
                    }
                    if (! isset($buckets[$label])) {
                        $buckets[$label] = ['count' => 0, 'amount' => 0.0];
                    }
                    if ($amt > 0) {
                        $buckets[$label]['count'] += 1;
                        $buckets[$label]['amount'] += $amt;
                    }
                }

                continue;
            }

            $label = $canonicalLabel($rawMethod);
            if (! isset($buckets[$label])) {
                $buckets[$label] = ['count' => 0, 'amount' => 0.0];
            }
            $buckets[$label]['count'] += 1;
            $buckets[$label]['amount'] += (float) $order->total;
        }

        $rows = [];
        foreach ($buckets as $method => $data) {
            $amount = round($data['amount'], 2);
            $percentage = $grossSales > 0 ? round(($amount / $grossSales) * 100, 1) : 0.0;

            $rows[] = [
                'method' => $method,
                'icon' => MenuIcon::forPaymentMethod($method),
                'count' => $data['count'],
                'amount' => $amount,
                'percentage' => min(100.0, $percentage),
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        return $rows;
    }

    public function render()
    {
        $settings = BusinessSetting::current();
        [$from, $to] = $this->resolveDateRange();

        $paidOrders = $this->queryPaidOrdersInRange($from, $to);
        $paidOrderIds = $paidOrders->pluck('id');

        $grossSales = round((float) $paidOrders->sum('total'), 2);
        $ordersCount = $paidOrders->count();
        $averageTicket = $ordersCount > 0 ? round($grossSales / $ordersCount, 2) : 0.0;

        $totalExpenses = round((float) CashMovement::query()
            ->where('type', 'outflow')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount'), 2);

        $netFlow = round($grossSales - $totalExpenses, 2);

        $paymentBreakdown = $this->buildPaymentBreakdown($paidOrders, $grossSales);

        $topProducts = collect();
        if ($paidOrderIds->isNotEmpty()) {
            $aggregated = OrderItem::query()
                ->select([
                    'product_id',
                    DB::raw('SUM(quantity) as units_sold'),
                    DB::raw('SUM(line_total) as total_revenue'),
                ])
                ->whereIn('order_id', $paidOrderIds)
                ->whereNotIn('status', ['cancelled_restocked', 'cancelled_wasted'])
                ->groupBy('product_id')
                ->orderByDesc('units_sold')
                ->orderByDesc('total_revenue')
                ->limit(10)
                ->get();

            $productsMap = Product::withTrashed()
                ->with(['category' => fn ($q) => $q->withTrashed()])
                ->whereIn('id', $aggregated->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $topProducts = $aggregated->map(function ($row) use ($productsMap): array {
                /** @var Product|null $product */
                $product = $productsMap->get($row->product_id);
                $productName = $product?->name ?? "Producto #{$row->product_id}";
                $categoryName = $product?->category?->name ?? 'General';

                return [
                    'product_id' => (int) $row->product_id,
                    'name' => $productName,
                    'category_name' => $categoryName,
                    'icon' => MenuIcon::for($categoryName, $productName),
                    'units_sold' => (int) $row->units_sold,
                    'revenue' => round((float) $row->total_revenue, 2),
                ];
            });
        }

        return view('livewire.reports-manager', [
            'settings' => $settings,
            'rangeFrom' => $from,
            'rangeTo' => $to,
            'grossSales' => $grossSales,
            'totalExpenses' => $totalExpenses,
            'netFlow' => $netFlow,
            'ordersCount' => $ordersCount,
            'averageTicket' => $averageTicket,
            'paymentBreakdown' => $paymentBreakdown,
            'topProducts' => $topProducts,
            'dbDriver' => DB::connection()->getDriverName(),
        ]);
    }
}
