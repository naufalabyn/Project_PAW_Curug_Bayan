<?php

namespace App\Http\Controllers;

use App\Models\FoodOrder;
use App\Models\Stall;
use App\Models\WebsiteSetting;
use App\Support\BookingCode;
use App\Support\DemoCheckout;
use App\Support\Labels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FoodController extends Controller
{
    public function index(Request $request)
    {
        return view('pengunjung.food', [
            'stalls' => Stall::where('active', true)->orderBy('name')->get(),
            'orders' => $request->user()->foodOrders()->with('stall')->latest('id')->paginate(8),
        ]);
    }

    public function stall(Request $request, Stall $stall)
    {
        abort_unless($stall->active, 404);

        $whatsapp = $this->whatsappNumber();

        return view('pengunjung.stall', [
            'stall' => $stall->load(['products.category']),
            'cart' => $request->session()->get('food_cart.'.$stall->id, []),
            'whatsapp' => $whatsapp,
            'demoWhatsapp' => $whatsapp === DemoCheckout::WHATSAPP_NUMBER,
        ]);
    }

    public function cart(Request $request, Stall $stall)
    {
        abort_unless($stall->active, 404);
        $data = $request->validate(['quantities' => 'required|array|max:250', 'quantities.*' => 'required|integer|min:0|max:50']);
        $quantities = array_filter(array_map('intval', $data['quantities']));
        $this->products($stall, $quantities);
        $request->session()->put('food_cart.'.$stall->id, $quantities);

        return back()->with('success', 'Keranjang telah diperbarui.');
    }

    private function products(Stall $stall, array $quantities, bool $lock = false)
    {
        $products = $stall->products()->where('active', true)->whereIn('id', array_keys($quantities))
            ->when($lock, fn ($query) => $query->lockForUpdate())->get();
        if ($products->count() !== count($quantities)) {
            throw ValidationException::withMessages(['quantities' => 'Sebagian menu sudah tidak tersedia. Perbarui keranjang Anda.']);
        }

        return $products;
    }

    public function checkout(Request $request, Stall $stall)
    {
        $cartKey = 'food_cart.'.$stall->id;
        $quantities = $request->session()->get($cartKey, []);
        $whatsapp = $this->whatsappNumber();
        if (! $quantities || ! $whatsapp) {
            throw ValidationException::withMessages(['quantities' => 'Simpan menu di keranjang dan pastikan layanan WhatsApp tersedia.']);
        }

        $order = DB::transaction(function () use ($request, $stall, $quantities, $whatsapp) {
            $locked = Stall::whereKey($stall->id)->where('active', true)->lockForUpdate()->firstOrFail();
            $products = $this->products($locked, $quantities, true);
            $total = $products->sum(fn ($product) => $product->price * $quantities[$product->id]);
            $order = $request->user()->foodOrders()->create([
                'stall_id' => $locked->id, 'total' => $total, 'code' => BookingCode::make('MB'), 'whatsapp_number' => $whatsapp,
            ]);
            foreach ($products as $product) {
                $order->details()->create([
                    'food_product_id' => $product->id, 'product_name' => $product->name,
                    'quantity' => $quantities[$product->id], 'unit_price' => $product->price,
                ]);
            }

            return $order;
        });
        $request->session()->forget($cartKey);

        if ($whatsapp === DemoCheckout::WHATSAPP_NUMBER) {
            return redirect()->route('pengunjung.food.show', $order);
        }

        return redirect()->away($this->whatsappUrl($order->load(['stall', 'details'])));
    }

    private function whatsappNumber(): ?string
    {
        return WebsiteSetting::current()->whatsapp_number ?: (DemoCheckout::enabled() ? DemoCheckout::WHATSAPP_NUMBER : null);
    }

    private function whatsappMessage(FoodOrder $order): string
    {
        $items = $order->details->map(fn ($item) => $item->quantity.' × '.$item->product_name)->implode("\n");

        return "Halo, saya ingin mengonfirmasi pesanan {$order->code} di {$order->stall->name}.\n\n"
            .$items."\n\nTotal ".Labels::rupiah($order->total);
    }

    private function whatsappUrl(FoodOrder $order): string
    {
        return 'https://wa.me/'.$order->whatsapp_number.'?text='.rawurlencode($this->whatsappMessage($order));
    }

    public function show(Request $request, FoodOrder $foodOrder)
    {
        abort_unless($foodOrder->user_id === $request->user()->id, 404);
        $foodOrder->load(['stall', 'details']);

        $demo = $foodOrder->whatsapp_number === DemoCheckout::WHATSAPP_NUMBER;

        return view('pengunjung.food-order', [
            'order' => $foodOrder,
            'whatsapp' => $demo ? null : $this->whatsappUrl($foodOrder),
            'demoMessage' => $demo ? $this->whatsappMessage($foodOrder) : null,
        ]);
    }
}
