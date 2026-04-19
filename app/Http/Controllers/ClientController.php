<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    private const SORTABLE = ['name', 'email', 'created_at'];

    public function index(Request $request): Response
    {
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        if (! in_array($sort, self::SORTABLE, true)) {
            $sort = 'name';
        }

        $clients = Client::query()
            ->where('user_id', $request->user()->id)
            ->withCount('invoices')
            ->orderBy($sort, $direction)
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'invoices_count' => $client->invoices_count,
                'created_at' => $client->created_at?->toDateString(),
            ]);

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Clients/Create');
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = $request->user()->clients()->create($request->validated());

        if ($request->wantsJson() || $request->header('X-Inertia-From-Modal')) {
            return redirect()->back()->with('created_client_id', $client->id);
        }

        return redirect()->route('clients.show', $client)->with('status', 'client_created');
    }

    public function show(Request $request, Client $client): Response
    {
        abort_unless($client->user_id === $request->user()->id, 404);

        $recentInvoices = Invoice::query()
            ->where('client_id', $client->id)
            ->orderByDesc('issue_date')
            ->limit(10)
            ->get()
            ->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'status' => $invoice->status,
                'currency' => $invoice->currency,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'total' => (float) $invoice->total,
            ]);

        $totals = Invoice::query()
            ->where('client_id', $client->id)
            ->selectRaw('status, SUM(total) as amount, COUNT(*) as cnt')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $stat = fn (string $status) => [
            'count' => (int) ($totals[$status]->cnt ?? 0),
            'amount' => (float) ($totals[$status]->amount ?? 0),
        ];

        return Inertia::render('Clients/Show', [
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'address' => $client->address,
                'city' => $client->city,
                'postal_code' => $client->postal_code,
                'country' => $client->country,
                'business_id' => $client->business_id,
                'tax_id' => $client->tax_id,
                'vat_id' => $client->vat_id,
                'iban' => $client->iban,
                'swift' => $client->swift,
                'notes' => $client->notes,
                'created_at' => $client->created_at?->toDateString(),
            ],
            'stats' => [
                'total_count' => (int) $totals->sum('cnt'),
                'paid' => $stat('paid'),
                'sent' => $stat('sent'),
                'overdue' => $stat('overdue'),
                'draft' => $stat('draft'),
            ],
            'recent_invoices' => $recentInvoices,
        ]);
    }
}
