<?php

namespace App\Http\Controllers;

use App\Models\Expence;
use App\Models\ExpenceImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminExpenceController extends Controller
{
    public function index(Request $request)
    {
        $query = Expence::with('images');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('amount', 'like', "%{$search}%");
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->input('to_date'));
        }

        $expences = $query
            ->latest('date')
            ->latest()
            ->paginate(10);

        return view('admin.expences.index', compact('expences'));
    }

    public function create()
    {
        return view('admin.expences.form', ['expence' => new Expence()]);
    }

    public function store(Request $request)
    {
        $expence = Expence::create($this->validateExpence($request));
        $this->storeImages($request, $expence);

        return redirect()->route('admin.expences.index')->with('success', 'Expense created successfully.');
    }

    public function edit(Expence $expence)
    {
        $expence->load('images');

        return view('admin.expences.form', compact('expence'));
    }

    public function update(Request $request, Expence $expence)
    {
        $expence->update($this->validateExpence($request));
        $this->storeImages($request, $expence);

        return redirect()->route('admin.expences.index', $request->only(['search', 'from_date', 'to_date']))
            ->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expence $expence)
    {
        foreach ($expence->images as $image) {
            Storage::disk('public')->delete($image->image);
        }

        $expence->delete();

        return redirect()->route('admin.expences.index')->with('success', 'Expense deleted successfully.');
    }

    public function destroyImage(ExpenceImage $image)
    {
        Storage::disk('public')->delete($image->image);
        $image->delete();

        return redirect()->back()->with('success', 'Image deleted successfully.');
    }

    private function validateExpence(Request $request)
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'nullable|string|max:255',
            'date' => 'nullable|date',
            'status' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        unset($validated['images']);

        return $validated;
    }

    private function storeImages(Request $request, Expence $expence)
    {
        if (!$request->hasFile('images')) {
            return;
        }

        foreach ($request->file('images') as $image) {
            $expence->images()->create([
                'image' => $image->store('expences', 'public'),
            ]);
        }
    }
}
