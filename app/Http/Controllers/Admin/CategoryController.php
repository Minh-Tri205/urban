<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Trang khung quản lý danh mục. Dữ liệu (danh sách, tìm kiếm, thêm, sửa, xóa) được tải
 * bằng JavaScript qua REST API App\Http\Controllers\Api\Admin\CategoryController.
 */
class CategoryController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.category.index', [
            'search' => trim((string) $request->query('search')),
        ]);
    }
}
