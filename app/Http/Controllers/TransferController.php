<?php

namespace App\Http\Controllers;

use App\Actions\Transfer\CreateTransfer;
use App\Actions\Transfer\DeleteTransfer;
use App\Actions\Transfer\UpdateTransfer;
use App\Http\Requests\Transfer\TransferDestroyRequest;
use App\Http\Requests\Transfer\TransferIndexRequest;
use App\Http\Requests\Transfer\TransferStoreRequest;
use App\Http\Requests\Transfer\TransferUpdateRequest;
use App\Models\Household;
use App\Models\Transfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransferController extends Controller
{
    /**
     * List the household's transfers of a month, newest first, optionally
     * those a member sent or received.
     */
    public function index(TransferIndexRequest $request): Response
    {
        $household = $request->household();
        $filters = $request->filters();

        $transfers = Transfer::forHousehold($household)
            ->inMonth($filters['month'])
            ->involving($filters['user_id'])
            ->with(['sender', 'receiver'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Transfer $transfer) => [
                'id' => $transfer->id,
                'date' => $transfer->date->toDateString(),
                'amount' => $transfer->amount,
                'description' => $transfer->description,
                'sender' => $transfer->sender->name,
                'receiver' => $transfer->receiver->name,
            ]);

        return Inertia::render('transfers/Index', [
            'transfers' => $transfers,
            'filters' => [
                'month' => $filters['month']->format('Y-m'),
                'member' => $filters['user_id'],
            ],
            'members' => $this->memberOptions($household),
            'currency' => $household->currency,
        ]);
    }

    /**
     * Show the form for recording a transfer.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Transfer::class);

        $household = $request->user()->currentHousehold() ?? abort(403);
        $members = $this->memberOptions($household);
        $receiver = collect($members)->first(fn (array $member) => $member['id'] !== $request->user()->id);

        return Inertia::render('transfers/Create', [
            'members' => $members,
            'currency' => $household->currency,
            'defaults' => [
                'from_user_id' => $request->user()->id,
                'to_user_id' => $receiver['id'] ?? null,
                'date' => now()->toDateString(),
            ],
        ]);
    }

    /**
     * Record a transfer.
     */
    public function store(TransferStoreRequest $request, CreateTransfer $createTransfer): RedirectResponse
    {
        $transfer = $createTransfer->handle($request->household(), $request->user(), $request->transferData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transfer recorded.')]);

        return to_route('transfers.index', ['month' => $transfer->date->format('Y-m')]);
    }

    /**
     * Show the form for editing a transfer.
     */
    public function edit(Transfer $transfer): Response
    {
        Gate::authorize('update', $transfer);

        return Inertia::render('transfers/Edit', [
            'transfer' => [
                'id' => $transfer->id,
                'from_user_id' => $transfer->from_user_id,
                'to_user_id' => $transfer->to_user_id,
                'amount' => $transfer->amount,
                'date' => $transfer->date->toDateString(),
                'description' => $transfer->description,
            ],
            'members' => $this->memberOptions($transfer->household),
            'currency' => $transfer->household->currency,
        ]);
    }

    /**
     * Update a transfer.
     */
    public function update(TransferUpdateRequest $request, Transfer $transfer, UpdateTransfer $updateTransfer): RedirectResponse
    {
        $updateTransfer->handle($transfer, $request->transferData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transfer updated.')]);

        return to_route('transfers.index', ['month' => $transfer->date->format('Y-m')]);
    }

    /**
     * Delete a transfer.
     */
    public function destroy(TransferDestroyRequest $request, Transfer $transfer, DeleteTransfer $deleteTransfer): RedirectResponse
    {
        $deleteTransfer->handle($transfer);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transfer deleted.')]);

        return back();
    }

    /**
     * The household's members, alphabetically.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function memberOptions(Household $household): array
    {
        return $household->members()
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name'])
            ->map(fn ($member) => ['id' => $member->id, 'name' => $member->name])
            ->values()
            ->all();
    }
}
