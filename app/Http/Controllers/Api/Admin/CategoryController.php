<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CategoryGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * REST API quản lý danh mục cho khu Admin (/api/admin/categories).
 * Dùng chung session đăng nhập với trang web (middleware web + admin).
 * Mọi phản hồi có dạng {success, message, data}.
 */
class CategoryController extends Controller
{
    /** GET /api/admin/categories?search= */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));

        $categories = Category::with('categoryGroup')
            ->withCount('products')
            ->when($search !== '', fn ($q) => $q->where('CategoryName', 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->orderBy('GroupID')
            ->orderBy('CategoryID')
            ->get();

        return $this->respond(true, 'Lấy danh sách danh mục thành công.', $categories->map(fn (Category $c) => $this->toArray($c))->values());
    }

    /** GET /api/admin/categories/{id} */
    public function show(int $id): JsonResponse
    {
        $category = Category::with('categoryGroup')->withCount('products')->find($id);

        if ($category === null) {
            return $this->respond(false, 'Danh mục không tồn tại.', null, 404);
        }

        return $this->respond(true, 'Lấy thông tin danh mục thành công.', $this->toArray($category));
    }

    /** POST /api/admin/categories */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        if ($data instanceof JsonResponse) {
            return $data;
        }

        $category = Category::create($data);

        return $this->respond(true, 'Thêm danh mục thành công.', $this->toArray($this->reload($category)), 201);
    }

    /** PUT /api/admin/categories/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $category = Category::find($id);

        if ($category === null) {
            return $this->respond(false, 'Cập nhật danh mục thất bại. Danh mục không tồn tại.', null, 404);
        }

        $data = $this->validated($request, $category);

        if ($data instanceof JsonResponse) {
            return $data;
        }

        $category->update($data);

        return $this->respond(true, 'Cập nhật danh mục thành công.', $this->toArray($this->reload($category)));
    }

    /** DELETE /api/admin/categories/{id} */
    public function destroy(int $id): JsonResponse
    {
        $category = Category::withCount('products')->find($id);

        if ($category === null) {
            return $this->respond(false, 'Xóa danh mục thất bại. Danh mục không tồn tại.', null, 404);
        }

        if ($category->products_count > 0) {
            return $this->respond(false, 'Không thể xóa danh mục vì có sản phẩm liên kết.', null, 409);
        }

        $category->delete();

        return $this->respond(true, 'Xóa danh mục thành công.', ['CategoryID' => $id]);
    }

    /** GET /api/admin/category-groups */
    public function groups(): JsonResponse
    {
        $groups = CategoryGroup::orderBy('GroupID')->get(['GroupID', 'GroupName']);

        return $this->respond(true, 'Lấy danh sách nhóm danh mục thành công.', $groups);
    }

    /** Kiểm tra dữ liệu như bản web cũ; lỗi trả 422 với thông báo đầu tiên trong message. */
    private function validated(Request $request, ?Category $ignore = null): array|JsonResponse
    {
        $input = [
            'CategoryName' => trim((string) $request->input('CategoryName')),
            'GroupID' => $request->input('GroupID'),
        ];

        $validator = validator($input, [
            'CategoryName' => [
                'required', 'string', 'max:100',
                Rule::unique('Categories', 'CategoryName')
                    ->where('GroupID', (int) $input['GroupID'])
                    ->ignore($ignore?->CategoryID, 'CategoryID'),
            ],
            'GroupID' => ['required', 'integer', 'exists:CategoryGroups,GroupID'],
        ], [
            'CategoryName.required' => 'Tên danh mục không được để trống.',
            'CategoryName.max' => 'Tên danh mục không được vượt quá 100 ký tự.',
            'CategoryName.unique' => 'Danh mục này đã tồn tại trong nhóm đã chọn.',
            'GroupID.*' => 'Nhóm danh mục không hợp lệ.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'data' => null,
                'errors' => $validator->errors(),
            ], 422);
        }

        return ['CategoryName' => $input['CategoryName'], 'GroupID' => (int) $input['GroupID']];
    }

    private function reload(Category $category): Category
    {
        return Category::with('categoryGroup')->withCount('products')->find($category->CategoryID);
    }

    private function toArray(Category $category): array
    {
        return [
            'CategoryID' => (int) $category->CategoryID,
            'CategoryName' => $category->CategoryName,
            'GroupID' => (int) $category->GroupID,
            'GroupName' => $category->categoryGroup?->GroupName,
            'products_count' => (int) $category->products_count,
        ];
    }

    private function respond(bool $success, string $message, mixed $data = null, int $status = 200): JsonResponse
    {
        return response()->json(['success' => $success, 'message' => $message, 'data' => $data], $status);
    }
}
