<?php

namespace App\Http\Controllers;

use App\Exports\ProductsExport;
use App\Imports\ProductsImport;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search'));
        $perPage = $request->input('per_page', 25);

        $query = Product::with(['category', 'unit', 'branch', 'warehouses']);
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('code', 'ILIKE', "%{$search}%")
                    ->orWhereHas('category', function ($catQuery) use ($search) {
                        $catQuery->where('name', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('unit', function ($unitQuery) use ($search) {
                        $unitQuery->where('name', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('branch', function ($branchQuery) use ($search) {
                        $branchQuery->where('name', 'ILIKE', "%{$search}%");
                    })
                    ->orWhereHas('warehouses', function ($warehouseQuery) use ($search) {
                        $warehouseQuery->where('name', 'ILIKE', "%{$search}%");
                    });
                

                if (in_array(strtolower($search), ['n/a', 'na'], true)) {
                    $q->orWhereNull('name')
                        ->orWhereNull('category_id')
                        ->orWhereNull('unit_id')
                        ->orWhereNull('branch_id')
                        ->orWhereNull('warehouses_id');
                }
            });
        }

        if ($request->filled('branch_id')){
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('warehouses_id')){
            $query->where('warehouses_id', $request->warehouses_id);
        }
        
        if ($request->filled('name')) {
        $query->where('name', 'ILIKE', '%' . trim((string) $request->name) . '%');
        }

        if ($request->filled('code')) {
            $query->where('code', 'ILIKE', '%' . trim((string) $request->code) . '%');
        }
        if ($request->filled('product_id')) {
            $query->where('id', $request->product_id);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', $request->unit_id);
        }
        $allProducts = Product::select('id', 'name', 'code')->orderBy('name') ->get();
        $branches = Branch::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();
        $products = $query->orderBy('category_id', 'asc')
            ->paginate($perPage === 'all' ? Product::count() : (int) $perPage)
            ->withQueryString();

        $stats = [
            'total_products' => Product::count(),
            'total_spend' => Product::sum('price'),
            'total_qty' => Product::sum('quantity'),
        ];

        return view('products.index', compact('products', 'categories','branches','warehouses' ,'units', 'search','allProducts','perPage', 'stats'));
    }

    public function create()
    {
        $categories = Category::all();
        $units = Unit::all();
        $branches = Branch::all();
        $warehouses = Warehouse::all();

        return view('products.create', compact('categories', 'units', 'branches', 'warehouses'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:tbl_products,code',
            'category_id' => 'nullable|exists:tbl_categories,id',
            'unit_id' => 'nullable|exists:tbl_units,id',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp',
            'branch_id' => 'nullable|exists:tbl_branches,id',
            'warehouses_id' => ['nullable',Rule::exists('tbl_warehouses', 'id')->where(function ($query) use ($request) {
                    if ($request->filled('branch_id')) {
                        $query->where('branch_id', $request->branch_id);
                    }
                }),
            ],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $imagePath = 'uploads/products/'.$filename;
        }

        Product::create([
            'name' => $request->name,
            'code' => $request->code,
            'category_id' => $request->category_id,
            'unit_id' => $request->unit_id,
            'cost' => $request->filled('cost') ? $request->cost : 0,
            'price' => $request->filled('price') ? $request->price : 0,
            'description' => $request->filled('description') ? $request->description : 'N/A',
            'image' => $imagePath,
            'branch_id' => $request->branch_id,
            'warehouses_id' => $request->warehouses_id,
        ]);

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    public function show($id)
    {
        $product = Product::with(['category', 'unit', 'branch', 'warehouses'])->findOrFail($id);

        return view('products.show', compact('product'));
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::all();
        $units = Unit::all();
        $branches = Branch::all();
        $warehouses = Warehouse::all();

        return view('products.edit', compact('product', 'categories', 'units', 'branches', 'warehouses'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:255', Rule::unique('tbl_products', 'code')->ignore($product->id)],
            'category_id' => 'nullable|exists:tbl_categories,id',
            'unit_id' => 'nullable|exists:tbl_units,id',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp',
            'branch_id' => 'nullable|exists:tbl_branches,id',
            'warehouses_id' => 'nullable|exists:tbl_warehouses,id',
        ]);

        if ($request->hasFile('image')) {
            if ($product->image && file_exists(public_path($product->image))) {
                @unlink(public_path($product->image));
            }

            $file = $request->file('image');
            $filename = time().'_'.$file->getClientOriginalName();
            $file->move(public_path('uploads/products'), $filename);
            $validated['image'] = 'uploads/products/'.$filename;
        }

        if (isset($product->user_id)) {
            $validated['user_id'] = $product->user_id;
        }

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image && file_exists(public_path($product->image))) {
            @unlink(public_path($product->image));
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->input('selected_products', []);
        if (! empty($ids)) {
            Product::whereIn('id', $ids)->delete();

            return redirect()->back()->with('success', 'Selected products deleted successfully!');
        }

        return redirect()->back()->with('error', 'No products selected.');
    }

    public function export(Request $request)
    {
        $selectedIds = array_filter(explode(',', $request->query('ids', '')));
        if (empty($selectedIds)) {
            return redirect()->back()->with('error', 'Please select at least one product to export.');
        }
        $fileName = 'products_export_'.now()->format('d_m_Y_H_i_s').'.xlsx';

        return Excel::download(new ProductsExport($selectedIds), $fileName);
    }

    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new ProductsImport, $request->file('excel_file'));

        return redirect()->back()->with('success', 'Products imported successfully!');
    }
}