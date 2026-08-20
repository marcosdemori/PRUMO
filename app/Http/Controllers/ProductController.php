<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $companyId = Auth::user()->company_id;
        $products = Product::with(['movements' => fn ($query) => $query->latest()->limit(5)])
            ->where('company_id', $companyId)->orderBy('name')->get();

        return view('products.index', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:80'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'numeric', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $initial = round((float) ($data['stock_quantity'] ?? 0), 3);
            $product = Product::create([
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'name' => $data['name'],
                'sku' => $data['sku'] ?: null,
                'sale_price' => round((float) $data['sale_price'], 2),
                'cost_price' => round((float) ($data['cost_price'] ?? 0), 2),
                'stock_quantity' => $initial,
                'minimum_stock' => round((float) ($data['minimum_stock'] ?? 0), 3),
                'active' => true,
            ]);

            if ($initial > 0) {
                StockMovement::create([
                    'company_id' => $user->company_id,
                    'branch_id' => $user->branch_id,
                    'product_id' => $product->id,
                    'type' => 'initial',
                    'quantity' => $initial,
                    'balance_after' => $initial,
                    'reason' => 'Estoque inicial',
                    'created_by_user_id' => $user->id,
                ]);
            }
        });

        return back()->with('success', 'Produto cadastrado.');
    }

    public function adjustStock(Request $request, Product $product): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($product->company_id === $user->company_id, 404);
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'reason' => ['required', 'string', 'max:180'],
        ]);

        DB::transaction(function () use ($user, $product, $data) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $delta = round((float) $data['quantity'], 3);
            $balance = round((float) $locked->stock_quantity + $delta, 3);
            if ($balance < 0) {
                throw ValidationException::withMessages(['quantity' => 'O ajuste deixaria o estoque negativo.']);
            }
            $locked->forceFill(['stock_quantity' => $balance])->save();
            StockMovement::create([
                'company_id' => $user->company_id,
                'branch_id' => $locked->branch_id ?? $user->branch_id,
                'product_id' => $locked->id,
                'type' => 'adjustment',
                'quantity' => $delta,
                'balance_after' => $balance,
                'reason' => $data['reason'],
                'created_by_user_id' => $user->id,
            ]);
        });

        return back()->with('success', 'Estoque ajustado.');
    }
}
