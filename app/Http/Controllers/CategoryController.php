<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\response;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{

    use response;
    public function index()
    {
        $category = new Category();
        return view('category', compact('category'));
    }

    public function create(Request $request)
    {
        try {
            $category = Category::withTrashed()->where('name', $request->name)->first();

            if ($category) {
                if ($category->trashed()) {
                    $category->restore();
                    return $this->success('Category restored successfully');
                } else {
                    return $this->error('Category already exists', 400);
                }
            }

            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:categories,name',
            ]);
            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }

            Category::create(['name' => $request->input('name')]);
            return $this->success('Inserted successfully');

        } catch (Exception $exception) {
            return $this->error($exception->getMessage(), 500);
        }
    }
    public function update(Request $request)
    {
        try {
            $id = $request->get('id');
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:categories,id',
                'name' => 'required',
                Rule::unique('categories', 'name')->ignore($id),
            ]);
            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }
            $category = Category::find($id);
            if (!$category) {
                return $this->error('Category not found.', 404);
            }
            $update = $category->update(['name' => $request->get('name')]);

            if ($update) {
                return $this->success('Category Updated Successfully.', 200);
            } else {
                return $this->error('No changes detected or invalid ID.', 400);
            }

        } catch (Exception $exception) {
            return $this->error($exception->getMessage(), 500);
        }

    }
    public function show($id)
    {
        $category = Category::find($id, ['id', 'name']);
        if (!$category) {
            return $this->error('Category not found.', 404);
        }
        return $this->successData($category);
    }

    public function destroy(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'id' => 'required|exists:categories,id'
            ]);

            if ($validator->fails()) {
                return $this->validatorerror($validator->errors());
            }

            $category = Category::find($request->id);

            if (!$category) {
                return $this->error('Category not found.', 404);
            }
            $category->delete();
            return $this->success('Deleted successfully');
        } catch (Exception $exception) {
            return $this->error($exception->getMessage(), 500);
        }
    }

    public function datatable(Request $request)
    {
        try {
            if ($request->ajax()) {
                return
                    datatables()->of(Category::query())
                        ->addColumn('actions', function ($category) {
                            return '
                    <button class="btn btn-warning btn-sm editBtn" data-id="' . $category->id . '">Edit</button>
                    <button class="btn btn-danger btn-sm deleteBtn" data-id="' . $category->id . '">Delete</button>';
                        })
                        ->rawColumns(['actions'])
                        ->make(true);

            }
            return redirect()->route('category_index');

        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()], 500);
        }

    }

}
