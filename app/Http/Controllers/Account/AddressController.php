<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AddressRequest;
use App\Models\Address;
use App\Services\Checkout\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function __construct(private readonly AddressService $addresses) {}

    public function index(Request $request): Response
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default_shipping')
            ->orderByDesc('is_default_billing')
            ->orderBy('label')
            ->orderBy('id')
            ->get()
            ->map(fn (Address $address): array => $this->addresses->present($address))
            ->values()
            ->all();

        return Inertia::render('account/addresses/index', [
            'addresses' => $addresses,
            'meta' => [
                'title' => 'Address Book',
                'description' => 'Manage your shipping and billing addresses.',
                'noindex' => true,
            ],
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $this->addresses->createForUser($request->user(), [
            ...$request->validated(),
            'is_default_shipping' => $request->boolean('is_default_shipping'),
            'is_default_billing' => $request->boolean('is_default_billing'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Address added.']);

        return to_route('account.addresses.index');
    }

    public function edit(Request $request, int $address): Response
    {
        $model = $this->ownedAddress($request, $address);

        return Inertia::render('account/addresses/edit', [
            'address' => $this->addresses->present($model),
            'meta' => [
                'title' => 'Edit Address',
                'description' => 'Update your saved address.',
                'noindex' => true,
            ],
        ]);
    }

    public function update(AddressRequest $request, int $address): RedirectResponse
    {
        $model = $this->ownedAddress($request, $address);

        $this->addresses->updateForUser($model, [
            ...$request->validated(),
            'is_default_shipping' => $request->boolean('is_default_shipping'),
            'is_default_billing' => $request->boolean('is_default_billing'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Address updated.']);

        return to_route('account.addresses.index');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $model = $this->ownedAddress($request, $address);

        $this->addresses->deleteAddress($model);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Address deleted.']);

        return to_route('account.addresses.index');
    }

    private function ownedAddress(Request $request, int $address): Address
    {
        return $request->user()->addresses()->findOrFail($address);
    }
}
