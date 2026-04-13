<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    public function index()
    {
        $addresses = Auth::user()->addresses()->orderByDesc('is_default')->orderByDesc('id')->get();
        return view('addresses.index', compact('addresses'));
    }

    public function create()
    {
        return view('addresses.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'postal_code' => 'required|string|max:8',
            'prefecture'  => 'required|string|max:20',
            'city'        => 'required|string|max:100',
            'address1'    => 'required|string|max:255',
            'address2'    => 'nullable|string|max:255',
            'phone'       => 'nullable|string|max:20',
            'is_default'  => 'boolean',
        ]);

        $user = Auth::user();

        if (!empty($data['is_default'])) {
            $user->addresses()->update(['is_default' => false]);
        }

        // 最初の住所は自動でデフォルト
        if ($user->addresses()->count() === 0) {
            $data['is_default'] = true;
        }

        $user->addresses()->create($data);

        return redirect()->route('addresses.index')->with('success', '住所を追加しました。');
    }

    public function edit(Address $address)
    {
        $this->authorize($address);
        return view('addresses.edit', compact('address'));
    }

    public function update(Request $request, Address $address)
    {
        $this->authorize($address);

        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'postal_code' => 'required|string|max:8',
            'prefecture'  => 'required|string|max:20',
            'city'        => 'required|string|max:100',
            'address1'    => 'required|string|max:255',
            'address2'    => 'nullable|string|max:255',
            'phone'       => 'nullable|string|max:20',
            'is_default'  => 'boolean',
        ]);

        if (!empty($data['is_default'])) {
            Auth::user()->addresses()->update(['is_default' => false]);
        }

        $address->update($data);

        return redirect()->route('addresses.index')->with('success', '住所を更新しました。');
    }

    public function destroy(Address $address)
    {
        $this->authorize($address);
        $address->delete();
        return redirect()->route('addresses.index')->with('success', '住所を削除しました。');
    }

    public function setDefault(Address $address)
    {
        $this->authorize($address);
        Auth::user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);
        return back()->with('success', 'デフォルト住所を変更しました。');
    }

    private function authorize(Address $address): void
    {
        if ($address->user_id !== Auth::id()) abort(403);
    }
}
