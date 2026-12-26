<?php

namespace App\Services;

use App\Models\CashMovement;
use App\Models\CashShift;
use App\Models\Order;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CashShiftService
{
    /**
     * Retorna el turno de caja abierto actualmente, o null si la caja está cerrada.
     */
    public function getCurrentOpenShift(): ?CashShift
    {
        return CashShift::query()
            ->with(['openedBy'])
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    /**
     * Abre un nuevo turno de caja con base inicial en efectivo dentro de una transacción.
     */
    public function openShift(int $userId, float $openingAmount, ?string $notes = null): CashShift
    {
        if ($openingAmount < 0) {
            throw new InvalidArgumentException('La base inicial en efectivo no puede ser negativa.');
        }

        return DB::transaction(function () use ($userId, $openingAmount, $notes): CashShift {
            // Bloquear cualquier turno abierto existente para evitar doble apertura concurrente
            $existingOpen = CashShift::query()
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existingOpen) {
                throw new DomainException('Ya existe un turno de caja abierto. Ciérralo antes de abrir uno nuevo.');
            }

            return CashShift::create([
                'opened_by_user_id' => $userId,
                'status' => 'open',
                'opening_amount' => round($openingAmount, 2),
                'sales_cash' => 0,
                'sales_nequi' => 0,
                'sales_daviplata' => 0,
                'sales_card' => 0,
                'total_inflows' => 0,
                'total_outflows' => 0,
                'opening_notes' => filled($notes) ? trim((string) $notes) : null,
                'opened_at' => now(),
            ]);
        });
    }

    /**
     * Registra una entrada (inflow) o salida menor (outflow) de efectivo en el turno abierto.
     */
    public function registerMovement(
        CashShift $shift,
        int $userId,
        string $type,
        float $amount,
        string $reason
    ): CashMovement {
        if (! in_array($type, ['inflow', 'outflow'], true)) {
            throw new InvalidArgumentException("Tipo de movimiento inválido '{$type}'. Usa 'inflow' o 'outflow'.");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('El monto del movimiento debe ser mayor a cero.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new InvalidArgumentException('Debes indicar el motivo del movimiento de caja.');
        }

        return DB::transaction(function () use ($shift, $userId, $type, $amount, $cleanReason): CashMovement {
            /** @var CashShift $lockedShift */
            $lockedShift = CashShift::query()
                ->where('id', $shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShift->status !== 'open') {
                throw new DomainException('No se pueden registrar movimientos en un turno de caja cerrado.');
            }

            $roundedAmount = round($amount, 2);

            $movement = CashMovement::create([
                'cash_shift_id' => $lockedShift->id,
                'user_id' => $userId,
                'type' => $type,
                'amount' => $roundedAmount,
                'reason' => $cleanReason,
            ]);

            // Actualizar acumulados de referencia en el turno
            if ($type === 'inflow') {
                $lockedShift->total_inflows = round((float) $lockedShift->total_inflows + $roundedAmount, 2);
            } else {
                $lockedShift->total_outflows = round((float) $lockedShift->total_outflows + $roundedAmount, 2);
            }
            $lockedShift->save();

            return $movement;
        });
    }

    /**
     * Calcula todos los totales financieros del turno desglosados por método de pago
     * (incluyendo órdenes con pago mixto en payment_details) y movimientos de caja menor.
     *
     * @return array{
     *   opening_amount: float,
     *   sales_cash: float,
     *   sales_nequi: float,
     *   sales_daviplata: float,
     *   sales_card: float,
     *   total_sales: float,
     *   total_inflows: float,
     *   total_outflows: float,
     *   expected_cash: float,
     *   orders_count: int
     * }
     */
    public function calculateShiftTotals(CashShift $shift): array
    {
        $orders = Order::query()
            ->where('cash_shift_id', $shift->id)
            ->where('status', 'paid')
            ->get(['id', 'total', 'payment_method', 'payment_details']);

        $salesCash = 0.0;
        $salesNequi = 0.0;
        $salesDaviplata = 0.0;
        $salesCard = 0.0;

        foreach ($orders as $order) {
            $method = $this->normalizeMethod((string) $order->payment_method);
            $orderTotal = (float) $order->total;

            if ($method === 'mixto') {
                $breakdown = $this->parseMixedPayment($order->payment_details ?? []);
                $salesCash += $breakdown['cash'];
                $salesNequi += $breakdown['nequi'];
                $salesDaviplata += $breakdown['daviplata'];
                $salesCard += $breakdown['card'];

                continue;
            }

            match ($method) {
                'efectivo' => $salesCash += $orderTotal,
                'nequi' => $salesNequi += $orderTotal,
                'daviplata' => $salesDaviplata += $orderTotal,
                'datafono' => $salesCard += $orderTotal,
                default => $salesCash += $orderTotal,
            };
        }

        $totalInflows = (float) CashMovement::query()
            ->where('cash_shift_id', $shift->id)
            ->where('type', 'inflow')
            ->sum('amount');

        $totalOutflows = (float) CashMovement::query()
            ->where('cash_shift_id', $shift->id)
            ->where('type', 'outflow')
            ->sum('amount');

        $openingAmount = round((float) $shift->opening_amount, 2);
        $salesCash = round($salesCash, 2);
        $salesNequi = round($salesNequi, 2);
        $salesDaviplata = round($salesDaviplata, 2);
        $salesCard = round($salesCard, 2);
        $totalInflows = round($totalInflows, 2);
        $totalOutflows = round($totalOutflows, 2);

        $totalSales = round($salesCash + $salesNequi + $salesDaviplata + $salesCard, 2);
        $expectedCash = round($openingAmount + $salesCash + $totalInflows - $totalOutflows, 2);

        return [
            'opening_amount' => $openingAmount,
            'sales_cash' => $salesCash,
            'sales_nequi' => $salesNequi,
            'sales_daviplata' => $salesDaviplata,
            'sales_card' => $salesCard,
            'total_sales' => $totalSales,
            'total_inflows' => $totalInflows,
            'total_outflows' => $totalOutflows,
            'expected_cash' => $expectedCash,
            'orders_count' => $orders->count(),
        ];
    }

    /**
     * Cierra el turno de caja con arqueo ciego, bloqueando el registro y guardando
     * el snapshot financiero completo y la diferencia (declarado - esperado).
     */
    public function closeShift(
        CashShift $shift,
        int $userId,
        float $declaredCash,
        ?string $notes = null
    ): CashShift {
        if ($declaredCash < 0) {
            throw new InvalidArgumentException('El efectivo declarado no puede ser negativo.');
        }

        return DB::transaction(function () use ($shift, $userId, $declaredCash, $notes): CashShift {
            /** @var CashShift $lockedShift */
            $lockedShift = CashShift::query()
                ->where('id', $shift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShift->status !== 'open') {
                throw new DomainException('Este turno de caja ya se encuentra cerrado.');
            }

            $totals = $this->calculateShiftTotals($lockedShift);
            $declared = round($declaredCash, 2);
            $difference = round($declared - $totals['expected_cash'], 2);

            $lockedShift->forceFill([
                'closed_by_user_id' => $userId,
                'status' => 'closed',
                'sales_cash' => $totals['sales_cash'],
                'sales_nequi' => $totals['sales_nequi'],
                'sales_daviplata' => $totals['sales_daviplata'],
                'sales_card' => $totals['sales_card'],
                'total_inflows' => $totals['total_inflows'],
                'total_outflows' => $totals['total_outflows'],
                'expected_cash' => $totals['expected_cash'],
                'declared_cash' => $declared,
                'difference' => $difference,
                'closing_notes' => filled($notes) ? trim((string) $notes) : null,
                'closed_at' => now(),
            ])->save();

            return $lockedShift->fresh(['openedBy', 'closedBy', 'movements.user']);
        });
    }

    /**
     * Normaliza el nombre del método de pago a una clave canónica sin tildes.
     */
    protected function normalizeMethod(string $method): string
    {
        $clean = mb_strtolower(trim($method));
        $clean = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $clean);

        return match (true) {
            str_contains($clean, 'mixto') => 'mixto',
            str_contains($clean, 'efectivo') || $clean === 'cash' => 'efectivo',
            str_contains($clean, 'nequi') => 'nequi',
            str_contains($clean, 'daviplata') => 'daviplata',
            str_contains($clean, 'datafono') || str_contains($clean, 'tarjeta') || $clean === 'card' => 'datafono',
            default => $clean,
        };
    }

    /**
     * Parsea payment_details de pagos mixtos soportando tanto el formato
     * ['splits' => [['method' => ..., 'amount' => ...]]] como mapas directos ['efectivo' => 20000, 'nequi' => 15000].
     *
     * @param  array<string|int, mixed>  $details
     * @return array{cash: float, nequi: float, daviplata: float, card: float}
     */
    protected function parseMixedPayment(array $details): array
    {
        $result = [
            'cash' => 0.0,
            'nequi' => 0.0,
            'daviplata' => 0.0,
            'card' => 0.0,
        ];

        $assign = function (string $rawMethod, float $amount) use (&$result): void {
            if ($amount <= 0) {
                return;
            }

            match ($this->normalizeMethod($rawMethod)) {
                'efectivo' => $result['cash'] += $amount,
                'nequi' => $result['nequi'] += $amount,
                'daviplata' => $result['daviplata'] += $amount,
                'datafono' => $result['card'] += $amount,
                default => null,
            };
        };

        // Formato 1: ['splits' => [['method' => 'Efectivo', 'amount' => 20000], ...], 'change' => 0]
        if (isset($details['splits']) && is_array($details['splits'])) {
            foreach ($details['splits'] as $split) {
                if (is_array($split) && isset($split['method'], $split['amount'])) {
                    $assign((string) $split['method'], (float) $split['amount']);
                }
            }

            // Si hubo cambio entregado en efectivo, descontarlo del efectivo neto que queda en gaveta
            $change = (float) ($details['change'] ?? 0);
            if ($change > 0 && $result['cash'] > 0) {
                $result['cash'] = max(0.0, round($result['cash'] - $change, 2));
            }

            return $result;
        }

        // Formato 2: lista de objetos [['method' => 'efectivo', 'amount' => 20000], ...]
        if (array_is_list($details)) {
            foreach ($details as $entry) {
                if (is_array($entry) && isset($entry['method'], $entry['amount'])) {
                    $assign((string) $entry['method'], (float) $entry['amount']);
                }
            }

            return $result;
        }

        // Formato 3: mapa directo ['efectivo' => 20000, 'nequi' => 15000]
        foreach ($details as $key => $value) {
            if (is_string($key) && is_numeric($value) && $key !== 'change') {
                $assign($key, (float) $value);
            }
        }

        return $result;
    }
}
