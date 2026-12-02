<?php

namespace App\Http\Controllers;

use App\Models\Categories;
use App\Models\Items;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ItemsController extends Controller
{



    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        $items = Items::with('category')->orderBy('title')->get();

        return view('items.index', compact('items'));
    }



    /**
     * Show the form for creating a new resource.
     */

    public function create()
    {
        $categories = Categories::orderBy('category')->get();

        return view('items.create', compact('categories'));
    }



    /**
     * Store a newly created resource in storage.
     */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price'       => ['required', 'numeric', 'min:0'],
            'quantity'    => ['required', 'integer', 'min:0'],
            'sku'         => ['required', 'string', 'max:255'],
            'picture'     => ['required', 'file', 'image', 'max:5120'],
        ]);

        $filename = $this->storeThreeImageSizes($request->file('picture'));

        $item = new Items;
        $item->category_id = $validated['category_id'];
        $item->title       = $validated['title'];
        $item->description = $validated['description'];
        $item->price       = $validated['price'];
        $item->quantity    = $validated['quantity'];
        $item->sku         = $validated['sku'];
        $item->picture     = $filename;
        $item->save();

        return redirect()
            ->route('items.index')
            ->with('success', 'A new item has been created.');
    }



    /**
     * Show the form for editing the specified resource.
     */

    public function edit(Items $item)
    {
        $categories = Categories::orderBy('category')->get();

        return view('items.edit', compact('item', 'categories'));
    }



    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, Items $item)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'price'       => ['required', 'numeric', 'min:0'],
            'quantity'    => ['required', 'integer', 'min:0'],
            'sku'         => ['required', 'string', 'max:255'],
            'picture'     => ['nullable', 'file', 'image', 'max:5120'],
        ]);

        $filename = $item->picture;

        if ($request->hasFile('picture')) {
            $this->deleteThreeImageSizes($item->picture);
            $filename = $this->storeThreeImageSizes($request->file('picture'));
        }

        $item->category_id = $validated['category_id'];
        $item->title       = $validated['title'];
        $item->description = $validated['description'];
        $item->price       = $validated['price'];
        $item->quantity    = $validated['quantity'];
        $item->sku         = $validated['sku'];
        $item->picture     = $filename;
        $item->save();

        return redirect()
            ->route('items.index')
            ->with('success', 'The item has been updated.');
    }



    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Items $item)
    {
        $this->deleteThreeImageSizes($item->picture);
        $item->delete();

        return redirect()
            ->route('items.index')
            ->with('success', 'Item deleted.');
    }

    private function storeThreeImageSizes(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = time() . '_' . uniqid() . '.' . $extension;
        $folder = 'items';

        Storage::disk('public')->makeDirectory($folder);

        // 1. Original uploaded image in storage/app/public/items
        Storage::disk('public')->putFileAs($folder, $file, $filename);

        // 2. Resized images in the same folder (Intervention Image v4)
        $manager = ImageManager::usingDriver(Driver::class); //

        $tnImage = $manager->decodePath($file->getRealPath()) //
            ->cover(100, 100)
            ->encodeUsingFileExtension($extension); //
        Storage::disk('public')->put($folder . '/tn_' . $filename, (string) $tnImage);

        $lrgImage = $manager->decodePath($file->getRealPath()) //
            ->cover(300, 300)
            ->encodeUsingFileExtension($extension); //
        Storage::disk('public')->put($folder . '/lrg_' . $filename, (string) $lrgImage);

        return $filename;
    }

    
    private function deleteThreeImageSizes(?string $filename): void
    {
        if (! $filename) {
            return;
        }

        $folder = 'items';

        Storage::disk('public')->delete([
            $folder . '/' . $filename,
            $folder . '/tn_' . $filename,
            $folder . '/lrg_' . $filename,
        ]);
    }
}