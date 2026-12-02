// Quản lý danh mục: mọi thao tác gọi REST API /api/admin/categories (xem routes/api.php)
// window.CategoryApi = { categories: url, groups: url } được khai báo trong view.

const categoryState = { groups: [], searchTimer: null, loadSeq: 0 };

// ===== Gọi API =====
async function categoryApi(url, method = 'GET', body = null) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const options = {
        method,
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token,
        },
    };

    if (body !== null) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    let response;
    try {
        response = await fetch(url, options);
    } catch (e) {
        return { ok: false, status: 0, success: false, message: 'Không thể kết nối tới máy chủ.', data: null };
    }

    let json = {};
    try {
        json = await response.json();
    } catch (e) {
        json = {};
    }

    let message = json.message;
    if (response.status === 419) {
        message = 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.';
    } else if (!message) {
        message = response.ok ? 'Thao tác thành công.' : 'Đã có lỗi xảy ra, vui lòng thử lại.';
    }

    return { ok: response.ok, status: response.status, success: response.ok && json.success !== false, message, data: json.data ?? null };
}

// ===== Toast: dựng lại đúng mẫu partials/admin-toast (urban-toast) =====
function showUrbanToast(message, type = 'success') {
    document.getElementById('urban-toast')?.remove();

    const toast = document.createElement('div');
    toast.id = 'urban-toast';
    toast.className = 'urban-toast ' + (type === 'success' ? 'urban-toast-success' : 'urban-toast-error');
    toast.innerHTML = `
        <div>
            <div class="urban-toast__title">${type === 'success' ? 'Thông báo' : 'Thông báo lỗi'}</div>
            <div>${escapeHtml(message)}</div>
        </div>
        <span class="urban-toast__close">×</span>`;
    toast.querySelector('.urban-toast__close').addEventListener('click', () => toast.remove());
    document.body.appendChild(toast);

    clearTimeout(showUrbanToast.timer);
    showUrbanToast.timer = setTimeout(() => toast.remove(), 4000);
}

// ===== Nhóm danh mục (select "Danh mục cha") =====
async function loadCategoryGroups() {
    const result = await categoryApi(window.CategoryApi.groups);
    if (!result.success) {
        showUrbanToast(result.message, 'error');
        return;
    }

    categoryState.groups = result.data || [];
    document.querySelectorAll('select.category-group-select').forEach(select => {
        const placeholder = select.dataset.placeholder;
        select.innerHTML = (placeholder ? `<option value="">${escapeHtml(placeholder)}</option>` : '')
            + categoryState.groups
                .map(g => `<option value="${escapeHtml(g.GroupID)}">${escapeHtml(g.GroupName)}</option>`)
                .join('');
    });
}

// ===== Danh sách danh mục =====
function renderCategories(categories) {
    const grid = document.getElementById('categoryGrid');
    if (!grid) return;

    if (!categories.length) {
        grid.innerHTML = '<p class="text-muted">Không tìm thấy danh mục nào.</p>';
        return;
    }

    grid.innerHTML = categories.map(c => `
        <div class="card">
            <div class="card-content">
                <div style="display: flex; align-items: start; gap: 1rem;">
                    <div
                        style="color: white; font-size: 25px; width: 64px; height: 64px; background: linear-gradient(135deg, var(--primary) 0%, var(--info) 100%); border-radius: var(--radius); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fa-solid fa-shirt"></i>
                    </div>
                    <div style="flex: 1;">
                        <h3>${escapeHtml(c.CategoryName)}</h3>
                        <p class="text-muted mt-1">${escapeHtml(c.GroupName ?? '')} · ${Number(c.products_count) || 0} sản phẩm</p>
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-outline btn-sm" data-action="edit" data-id="${Number(c.CategoryID)}">Sửa
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" data-action="delete" data-id="${Number(c.CategoryID)}">Xóa
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>`).join('');
}

function currentSearch() {
    return (document.getElementById('searchInput')?.value ?? '').trim();
}

async function loadCategories() {
    const search = currentSearch();
    const seq = ++categoryState.loadSeq;
    const url = new URL(window.CategoryApi.categories, window.location.origin);
    if (search !== '') url.searchParams.set('search', search);

    const result = await categoryApi(url.toString());
    if (seq !== categoryState.loadSeq) return; // đã có lần tìm kiếm mới hơn

    if (!result.success) {
        showUrbanToast(result.message, 'error');
        return;
    }

    categoryState.categories = result.data || [];
    renderCategories(categoryState.categories);

    // Giữ ?search= trên thanh địa chỉ để tải lại trang vẫn đúng kết quả
    const pageUrl = new URL(window.location.href);
    if (search !== '') pageUrl.searchParams.set('search', search); else pageUrl.searchParams.delete('search');
    window.history.replaceState(null, '', pageUrl);

    const clearBtn = document.getElementById('clearSearchBtn');
    if (clearBtn) clearBtn.style.display = search !== '' ? '' : 'none';
}

// ===== Thêm =====
async function submitCreateForm(event) {
    event.preventDefault();
    const form = event.target;
    const submitBtn = form.querySelector('[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    const result = await categoryApi(window.CategoryApi.categories, 'POST', {
        CategoryName: form.querySelector('[name="CategoryName"]').value,
        GroupID: form.querySelector('[name="GroupID"]').value,
    });

    if (submitBtn) submitBtn.disabled = false;
    showUrbanToast(result.message, result.success ? 'success' : 'error');

    if (result.success) {
        form.reset();
        closeModal('addCategoryModal');
        loadCategories();
    }
}

// ===== Sửa =====
// Hàm riêng để fill dữ liệu cho edit category
function fillEditCategoryModal(categoryId, categoryName, groupId) {
    const modal = document.getElementById('editCategoryModal');
    if (modal) {
        const categoryNameInput = modal.querySelector('input[name="CategoryName"]');
        const categoryIdInput = modal.querySelector('input[name="CategoryID"]');
        const categoryGroupSelect = modal.querySelector('select[name="GroupID"]');

        if (categoryGroupSelect) categoryGroupSelect.value = groupId;
        if (categoryNameInput) categoryNameInput.value = categoryName;
        if (categoryIdInput) categoryIdInput.value = categoryId;

        // Mở modal sau khi fill xong
        openModal(categoryId, 'editCategoryModal');
    }
}

async function submitUpdateForm() {
    const form = document.getElementById('editCategoryForm');
    if (!form) return;

    const id = form.querySelector('[name="CategoryID"]').value;
    const result = await categoryApi(`${window.CategoryApi.categories}/${encodeURIComponent(id)}`, 'PUT', {
        CategoryName: form.querySelector('[name="CategoryName"]').value,
        GroupID: form.querySelector('[name="GroupID"]').value,
    });

    showUrbanToast(result.message, result.success ? 'success' : 'error');

    if (result.success) {
        closeModal('editCategoryModal');
        loadCategories();
    } else if (result.status === 404) {
        // Danh mục đã bị xóa ở nơi khác
        closeModal('editCategoryModal');
        loadCategories();
    }
}

// ===== Xóa =====
async function confirmDelete(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa danh mục này không?')) return;

    const result = await categoryApi(`${window.CategoryApi.categories}/${encodeURIComponent(id)}`, 'DELETE');
    showUrbanToast(result.message, result.success ? 'success' : 'error');

    if (result.success || result.status === 404) {
        loadCategories();
    }
}

// ===== Khởi tạo =====
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('createCategoryForm')?.addEventListener('submit', submitCreateForm);

    // Enter trong form sửa: gửi bằng API thay vì submit form
    document.getElementById('editCategoryForm')?.addEventListener('submit', event => {
        event.preventDefault();
        if (validateForm('editCategoryForm')) submitUpdateForm();
    });

    // Tìm kiếm: gõ để lọc (chờ 300ms), Enter tìm ngay
    const searchForm = document.getElementById('searchCategoryForm');
    const searchInput = document.getElementById('searchInput');
    searchForm?.addEventListener('submit', event => {
        event.preventDefault();
        clearTimeout(categoryState.searchTimer);
        loadCategories();
    });
    searchInput?.addEventListener('input', () => {
        clearTimeout(categoryState.searchTimer);
        categoryState.searchTimer = setTimeout(loadCategories, 300);
    });
    document.getElementById('clearSearchBtn')?.addEventListener('click', event => {
        event.preventDefault();
        if (searchInput) searchInput.value = '';
        loadCategories();
    });

    // Nút Sửa / Xóa trên từng thẻ danh mục
    document.getElementById('categoryGrid')?.addEventListener('click', event => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;

        const id = Number(button.dataset.id);
        if (button.dataset.action === 'delete') {
            confirmDelete(id);
            return;
        }

        const category = (categoryState.categories || []).find(c => Number(c.CategoryID) === id);
        if (category) fillEditCategoryModal(category.CategoryID, category.CategoryName, category.GroupID);
    });

    loadCategoryGroups().then(loadCategories);
});
