<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Client;
use App\Models\Invoice;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Rikudou\Iban\Iban\IBAN;
use rikudou\SkQrPayment\Iban\IbanBicPair;
use rikudou\SkQrPayment\QrPayment;
use Throwable;

class InvoiceController extends Controller
{
    private const SORTABLE = ['number', 'status', 'issue_date', 'due_date', 'total'];

    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, self::SORTABLE, true)) {
            $sort = 'issue_date';
        }

        $invoices = Invoice::query()
            ->where('user_id', $request->user()->id)
            ->with('client:id,name')
            ->orderBy($sort, $direction)
            ->get()
            ->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'status' => $invoice->status,
                'currency' => $invoice->currency,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'total' => (float) $invoice->total,
                'client' => $invoice->client ? [
                    'id' => $invoice->client->id,
                    'name' => $invoice->client->name,
                ] : null,
            ]);

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(Request $request): Response
    {
        $clients = Client::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
            ]);

        return Inertia::render('Invoices/Create', [
            'clients' => $clients,
            'next_number' => $this->suggestNextNumber($request->user()->id),
        ]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $invoice = DB::transaction(function () use ($data, $user) {
            $subtotal = collect($data['items'])
                ->sum(fn ($i) => round((float) $i['quantity'] * (float) $i['unit_price'], 2));
            $tax = round($subtotal * ((float) $data['tax_rate'] / 100), 2);
            $total = round($subtotal + $tax, 2);

            $invoice = $user->invoices()->create([
                'client_id' => $data['client_id'],
                'number' => $data['number'],
                'status' => $data['status'],
                'currency' => $data['currency'],
                'issue_date' => $data['issue_date'],
                'due_date' => $data['due_date'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
            ]);

            foreach ($data['items'] as $index => $item) {
                $lineTotal = round((float) $item['quantity'] * (float) $item['unit_price'], 2);
                $invoice->items()->create([
                    'name' => $item['name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $lineTotal,
                    'sort_order' => $index,
                ]);
            }

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice);
    }

    private function suggestNextNumber(int $userId): string
    {
        $year = now()->format('Y');
        $prefix = "INV-{$year}-";

        $last = Invoice::query()
            ->where('user_id', $userId)
            ->where('number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('number');

        $seq = 1;
        if ($last) {
            $seq = (int) substr($last, strlen($prefix)) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        $invoice->load('client', 'user:id,name,email,iban,swift', 'items');

        $variableSymbol = preg_replace('/\D/', '', $invoice->number) ?: (string) $invoice->id;

        return Inertia::render('Invoices/Show', [
            'invoice' => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'status' => $invoice->status,
                'currency' => $invoice->currency,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'paid_at' => $invoice->paid_at?->toIso8601String(),
                'subtotal' => (float) $invoice->subtotal,
                'tax' => (float) $invoice->tax,
                'total' => (float) $invoice->total,
                'notes' => $invoice->notes,
                'internal_note' => $invoice->internal_note,
                'variable_symbol' => $variableSymbol,
                'supplier' => [
                    'name' => $invoice->user->name,
                    'email' => $invoice->user->email,
                    'iban' => $invoice->user->iban,
                    'swift' => $invoice->user->swift,
                ],
                'client' => [
                    'id' => $invoice->client->id,
                    'name' => $invoice->client->name,
                    'email' => $invoice->client->email,
                    'phone' => $invoice->client->phone,
                    'tax_id' => $invoice->client->tax_id,
                    'address' => $invoice->client->address,
                ],
                'items' => $invoice->items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                ]),
                'pay_by_square_qr' => $this->generatePayBySquareQr(
                    iban: $invoice->user->iban,
                    swift: $invoice->user->swift,
                    amount: (float) $invoice->total,
                    currency: $invoice->currency,
                    variableSymbol: $variableSymbol,
                    comment: $invoice->number,
                ),
            ],
        ]);
    }

    private function generatePayBySquareQr(
        ?string $iban,
        ?string $swift,
        float $amount,
        string $currency,
        string $variableSymbol,
        string $comment,
    ): ?string {
        if (! $iban) {
            return null;
        }

        try {
            $ibanObject = $swift
                ? new IbanBicPair(new IBAN($iban), $swift)
                : new IBAN($iban);

            $payment = new QrPayment($ibanObject);
            $payment->setAmount($amount);
            $payment->setCurrency($currency);
            $payment->setVariableSymbol($variableSymbol);
            $payment->setComment($comment);

            $qrString = $payment->getQrString();

            return (new Builder())
                ->build(data: $qrString, size: 240, margin: 8)
                ->getDataUri();
        } catch (Throwable) {
            return null;
        }
    }
}
