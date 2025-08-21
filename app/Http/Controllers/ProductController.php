<?php

namespace App\Http\Controllers;
use App\response;
use Exception;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    use response;
    public function index()
    {
        $product = new Product();
        $categories = Category::all();
        return view('product', compact('product', 'categories'));
    }

    public function datatable(Request $request)
    {
        try {
            $query = Product::query()
                ->select('products.*', 'categories.name as category_name')
                ->join('categories', function ($join) {
                    $join->on('products.category_id', '=', 'categories.id')
                        ->whereNull('categories.deleted_at');
                })
                ->with([
                    'images' => function ($q) {
                        $q->select('id', 'product_id', 'image_path')->limit(1);
                    }
                ])
                ->whereNull('products.deleted_at')
                ->when($request->filled('search_category'), function ($query) use ($request) {
                    $query->where('categories.name', 'like', '%' . $request->search_category . '%');
                })
                ->when($request->has('category_id') && intval($request->category_id) > 0, function ($query) use ($request) {
                    $query->where('category_id', intval($request->category_id));
                })
                ->when($request->filled('price_from'), function ($query) use ($request) {
                    $query->where('price', '>=', floatval($request->price_from));
                })
                ->when($request->filled('price_to'), function ($query) use ($request) {
                    $query->where('price', '<=', floatval($request->price_to));
                })
                ->when($request->filled('price_sort'), function ($query) use ($request) {
                    $direction = $request->price_sort === 'asc' ? 'asc' : 'desc';
                    $query->orderBy('price', $direction);
                });
                // ->when($request->filled('order_column') && $request->filled('order_dir'), function ($query) use ($request) {
                //     $query->orderBy(
                //         $request->order_column === 'category_name' ? 'categories.name' : 'products.' . $request->order_column,
                //         strtolower($request->order_dir) === 'desc' ? 'desc' : 'asc'
                //     );
                // });


            return DataTables::of($query)

                ->addColumn('image', function ($product) {
                    return $product->images->first()->image_path ?? '';
                })
                ->addColumn('actions', function ($product) {
                    return "
                    <button class='btn btn-sm btn-primary editBtn'
                        data-id='{$product->id}'
                        data-name='" . e($product->name) . "'
                        data-category-id='{$product->category_id}'
                        data-price='{$product->price}'
                        data-quantity='{$product->quantity}'
                        data-colour='" . e($product->colour) . "'>
                        Edit
                    </button>
                    <button class='btn btn-sm btn-danger deleteBtn' data-id='{$product->id}'>Delete</button>
                ";
                })
                ->rawColumns(['actions', 'image'])

                ->make(true);

        } catch (Exception $exception) {
            return $this->error($exception->getMessage(), 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $product = Product::withTrashed()
                ->where('name', $request->name)
                ->first();

            if ($product) {
                if ($product->trashed()) {
                    $product->restore();

                    return $this->success('Product restored successfully.');
                } else {
                    return $this->error('Product already exists.', 400);
                }
            }
            $rules = [
                'name' => 'required|string|max:255',
                'price' => 'required|numeric|min:0',
                'quantity' => 'required|integer|min:0',
                'colour' => 'required|string|max:50',
                'category_id' => 'required|exists:categories,id',
                'images.*' => 'required|image|mimes:jpg,jpeg,png|max:2048',
                'images' => 'required|array|min:2|max:10',
            ];

            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }

            DB::beginTransaction();
            $param = $request->only(['name', 'price', 'quantity', 'colour', 'category_id']);
            $product = Product::create($param);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $extension = $file->getClientOriginalExtension();
                    $filename = time() . '_' . rand(0, 99) . '.' . $extension;
                    $file->storeAs('products', $filename, 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $filename
                    ]);
                }
            }
            if ($product) {
                DB::commit();
                return $this->success('Product added successfully.');
            } else {
                DB::rollBack();
                return $this->error('No changes detected or invalid ID.', 400);
            }

        } catch (Exception $exception) {
            DB::rollBack();
            return $this->error($exception->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $product = Product::with('images')->find($id);
            if (!$product) {
                return $this->error('Product not found.', 404);
            }
            return $this->successData($product);
        } catch (Exception $exception) {
            return $this->error($exception->getMessage());
        }
    }

    public function update(Request $request)
    {
        try {
            $id = $request->get('id');
            $existingCount = ProductImage::where('product_id', $id)->count();
            $validator = Validator::make($request->all(), [
                'name' => [
                    'required','string','max:255',Rule::unique('products')->ignore($id)
                ],
                'price' => 'required|numeric|min:0',
                'quantity' => 'required|integer|min:0',
                'colour' => 'required|string|max:50',
                'category_id' => 'required|exists:categories,id',
                'images.*' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
                'images' => 'nullable|array|min:0|max:' . (10 - $existingCount),
            ]);

            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }

            DB::beginTransaction();
            $product = Product::find($id);
            if (!$product) {
                return $this->error('Product not found.', 404);
            }

            $param = $request->only(['name', 'price', 'quantity', 'colour', 'category_id']);
            $update = $product->update($param);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $extension = $file->getClientOriginalExtension();
                    $filename = time() . '_' . rand(0, 99) . '.' . $extension;
                    $file->storeAs('products', $filename, 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $filename
                    ]);
                }
            }
            if ($update) {
                DB::commit();
                return $this->success('Product updated successfully.');
            } else {
                DB::rollBack();
                return $this->error('No changes detected or invalid ID.', 400);
            }

        } catch (Exception $exception) {
            DB::rollBack();
            return $this->error($exception->getMessage(), 500);
        }
    }

    public function destroy(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:products,id',
            ]);

            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }

            Product::where('id', $request->id)->delete();
            return $this->success('Product deleted successfully.');

        } catch (Exception $exception) {
            return $this->error($exception->getMessage());
        }
    }

    public function fetchImages(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:products,id'
            ]);

            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }

            $images = ProductImage::select('id', 'image_path')->where('product_id', $request->id)->get();

            return $this->successData(['images' => $images]);
        } catch (Exception $exception) {
            return $this->error($exception->getMessage());
        }
    }

    public function deleteImage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:products_image,id'
            ]);
            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }
            $image = ProductImage::select('id', 'product_id', 'image_path')->where('id', $request->id)->first();

            $imageCount = ProductImage::where('product_id', $image->product_id)->count();
            if ($imageCount <= 2) {
                return $this->error('A product must have at least 2 images.');
            }

            $storagePath = 'products/' . $image->image_path;
            if (Storage::disk('public')->exists($storagePath)) {
                Storage::disk('public')->delete($storagePath);
            } else {
                return $this->error('File does not exists.', 404);
            }
            $image->delete();
            return $this->success('Image deleted successfully.');


        } catch (Exception $exception) {
            return $this->error($exception->getMessage());
        }

    }

}




