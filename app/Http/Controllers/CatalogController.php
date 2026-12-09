<?php

namespace App\Http\Controllers;

use App\Models\FoodCategory;
use App\Models\FoodOrder;
use App\Models\FoodProduct;
use App\Models\Stall;
use App\Models\TicketCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class CatalogController extends Controller
{
    public function tickets()
    {
        return view('manajer.tickets', ['categories' => TicketCategory::orderBy('name')->paginate(12)]);
    }

    public function saveTicket(Request $request, ?TicketCategory $category = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('ticket_categories')->ignore($category)],
            'price' => 'required|integer|min:1|max:100000000',
            'active' => 'required|boolean',
        ]);
        ($category ?? new TicketCategory)->fill($data)->save();

        return redirect()->route('manajer.catalog.tickets')->with('success', 'Kategori tiket disimpan.');
    }

    public function food()
    {
        return view('manajer.food', [
            'stalls' => Stall::orderBy('name')->paginate(10),
            'orders' => FoodOrder::with(['user', 'stall', 'details'])->latest('id')->paginate(10, ['*'], 'orders'),
        ]);
    }

    public function stall(?Stall $stall = null)
    {
        return view('manajer.stall', [
            'stall' => $stall?->load('products.category'),
            'categories' => FoodCategory::orderBy('name')->get(),
        ]);
    }

    public function saveStall(Request $request, ?Stall $stall = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('stalls')->ignore($stall)],
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=4000,max_height=4000',
            'active' => 'required|boolean',
        ]);
        $stall ??= new Stall;
        $this->saveImage($request, $stall, $data, 'stalls');

        return redirect()->route('manajer.catalog.stall', $stall)->with('success', 'Data warung disimpan.');
    }

    public function saveProduct(Request $request, Stall $stall, ?FoodProduct $product = null)
    {
        abort_if($product && $product->stall_id !== $stall->id, 404);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'food_category_id' => 'required|integer|exists:food_categories,id',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|integer|min:1|max:100000000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=4000,max_height=4000',
            'active' => 'required|boolean',
        ]);
        $this->saveImage($request, $product ?? new FoodProduct, $data + ['stall_id' => $stall->id], 'products');

        return redirect()->route('manajer.catalog.stall', $stall)->with('success', 'Data menu disimpan.');
    }

    private function saveImage(Request $request, Model $model, array $data, string $directory): void
    {
        $image = $request->file('image');
        $old = $model->image_path;
        unset($data['image']);
        $path = null;
        if ($image) {
            $path = $image->store($directory, 'public');
            abort_unless($path, 500);
            $data['image_path'] = $path;
        }
        try {
            $model->fill($data)->save();
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }
        if ($path && $old) {
            Storage::disk('public')->delete($old);
        }
    }
}
