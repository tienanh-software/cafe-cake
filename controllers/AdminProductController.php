<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Categories.php';
require_once __DIR__ . '/../models/MenuVariants.php';
require_once __DIR__ . '/AdminAuthController.php';

class AdminProductController
{
    private PDO $conn;
    private Categories $categoryModel;
    private MenuVariants $variantModel;

    public function __construct()
    {
        $this->conn = (new Database())->connect();
        $this->categoryModel = new Categories();
        $this->variantModel = new MenuVariants();
    }

    private function handleImageUpload(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }

        $uploadDir = __DIR__ . '/../assets/images';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . '/' . $filename;

        if (move_uploaded_file((string)$file['tmp_name'], $target)) {
            return 'assets/images/' . $filename;
        }

        return null;
    }

    public function categories(): void
    {
        AdminAuthController::requireAdminRole();

        $categories = $this->categoryModel->getAll();
        $itemCounts = [];
        $rows = $this->conn->query("SELECT category_id, COUNT(*) AS total FROM MENU_ITEM GROUP BY category_id")->fetchAll();
        foreach ($rows as $r) {
            $itemCounts[(int)$r['category_id']] = (int)$r['total'];
        }

        require_once __DIR__ . '/../views/admin/categories.php';
    }

    public function variants(): void
    {
        AdminAuthController::requireAdminRole();

        $variants = $this->variantModel->getAll();
        $products = $this->conn->query(
            "SELECT item_id, item_name FROM MENU_ITEM ORDER BY item_name ASC"
        )->fetchAll();

        require_once __DIR__ . '/../views/admin/variants.php';
    }

    public function index(): void
    {
        AdminAuthController::requireAdminRole();

        $categories = $this->categoryModel->getAll();

        $itemsStmt = $this->conn->query(
            "SELECT mi.*, c.category_name
             FROM MENU_ITEM mi
             LEFT JOIN CATEGORY c ON mi.category_id = c.category_id
             ORDER BY mi.item_id DESC"
        );
        $products = $itemsStmt->fetchAll();

        $variantsByItem = [];
        foreach ($this->variantModel->getAll() as $v) {
            $variantsByItem[(int)$v['item_id']][] = $v;
        }

        require_once __DIR__ . '/../views/admin/products.php';
    }

    public function storeCategory(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim((string)($_POST['category_name'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $status = trim((string)($_POST['status'] ?? 'Hiển thị'));
            if ($name !== '') {
                $this->categoryModel->create($name, $desc !== '' ? $desc : null, $status);
                $_SESSION['flash_success'] = "Đã thêm danh mục '{$name}'.";
            } else {
                $_SESSION['flash_error'] = 'Tên danh mục không được để trống.';
            }
        }
        header('Location: index.php?page=admin_categories');
        exit;
    }

    public function updateCategory(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['category_id'] ?? 0);
            $name = trim((string)($_POST['category_name'] ?? ''));
            $desc = trim((string)($_POST['description'] ?? ''));
            $status = trim((string)($_POST['status'] ?? 'Hiển thị'));
            if ($id > 0 && $name !== '') {
                $this->categoryModel->update($id, $name, $desc !== '' ? $desc : null, $status);
                $_SESSION['flash_success'] = "Đã cập nhật danh mục #{$id}.";
            }
        }
        header('Location: index.php?page=admin_categories');
        exit;
    }

    public function deleteCategory(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->categoryModel->delete($id);
                $_SESSION['flash_success'] = "Đã xóa danh mục #{$id}.";
            } catch (Throwable $e) {
                $_SESSION['flash_error'] = 'Không thể xóa danh mục đang có sản phẩm hoặc đơn hàng liên quan.';
            }
        }
        header('Location: index.php?page=admin_categories');
        exit;
    }

    public function storeProduct(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim((string)($_POST['item_name'] ?? ''));
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $desc = trim((string)($_POST['description'] ?? ''));
            $options = trim((string)($_POST['options'] ?? ''));
            $status = trim((string)($_POST['status'] ?? 'Còn món'));
            $imageUrl = trim((string)($_POST['image_url'] ?? ''));

            $uploaded = $this->handleImageUpload($_FILES['image_file'] ?? null);
            if ($uploaded !== null) {
                $imageUrl = $uploaded;
            }

            $defaultVariant = trim((string)($_POST['default_variant_name'] ?? 'Size Tiêu Chuẩn'));
            $defaultPrice = (float)($_POST['default_price'] ?? 0);

            if ($name === '' || $categoryId <= 0) {
                $_SESSION['flash_error'] = 'Vui lòng nhập tên món và chọn danh mục.';
            } else {
                $stmt = $this->conn->prepare(
                    "INSERT INTO MENU_ITEM (item_name, description, status, image_url, options, category_id)
                     VALUES (:name, :description, :status, :image_url, :options, :category_id)"
                );
                $stmt->execute([
                    ':name' => $name,
                    ':description' => $desc !== '' ? $desc : null,
                    ':status' => $status,
                    ':image_url' => $imageUrl !== '' ? $imageUrl : null,
                    ':options' => $options !== '' ? $options : null,
                    ':category_id' => $categoryId,
                ]);
                $itemId = (int)$this->conn->lastInsertId();

                if ($defaultPrice > 0) {
                    $this->variantModel->create(
                        $defaultVariant !== '' ? $defaultVariant : 'Size Tiêu Chuẩn',
                        $defaultPrice,
                        $itemId
                    );
                }

                $_SESSION['flash_success'] = "Đã thêm món '{$name}'.";
            }
        }
        header('Location: index.php?page=admin_products');
        exit;
    }

    public function updateProduct(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $itemId = (int)($_POST['item_id'] ?? 0);
            $name = trim((string)($_POST['item_name'] ?? ''));
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $desc = trim((string)($_POST['description'] ?? ''));
            $options = trim((string)($_POST['options'] ?? ''));
            $status = trim((string)($_POST['status'] ?? 'Còn món'));

            $currentImageUrl = trim((string)($_POST['current_image_url'] ?? ''));
            $imageUrl = trim((string)($_POST['image_url'] ?? ''));

            $uploaded = $this->handleImageUpload($_FILES['image_file'] ?? null);
            if ($uploaded !== null) {
                // Ưu tiên ảnh vừa upload
                $imageUrl = $uploaded;
            } elseif ($imageUrl === '') {
                // Không nhập URL mới và không upload file -> giữ ảnh hiện tại
                $imageUrl = $currentImageUrl;
            }

            if ($itemId > 0 && $name !== '' && $categoryId > 0) {
                $stmt = $this->conn->prepare(
                    "UPDATE MENU_ITEM
                     SET item_name = :name,
                         description = :description,
                         status = :status,
                         image_url = :image_url,
                         options = :options,
                         category_id = :category_id
                     WHERE item_id = :id"
                );
                $stmt->execute([
                    ':name' => $name,
                    ':description' => $desc !== '' ? $desc : null,
                    ':status' => $status,
                    ':image_url' => $imageUrl !== '' ? $imageUrl : null,
                    ':options' => $options !== '' ? $options : null,
                    ':category_id' => $categoryId,
                    ':id' => $itemId,
                ]);
                $_SESSION['flash_success'] = "Đã cập nhật món #{$itemId}.";
            }
        }
        header('Location: index.php?page=admin_products');
        exit;
    }


    public function deleteProduct(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $this->conn->prepare("DELETE FROM MENU_ITEM WHERE item_id = :id");
                $stmt->execute([':id' => $id]);
                $_SESSION['flash_success'] = "Đã xóa món #{$id}.";
            } catch (Throwable $e) {
                $_SESSION['flash_error'] = 'Không thể xóa món đã có trong đơn hàng. Hãy chuyển trạng thái sang Hết món.';
            }
        }
        header('Location: index.php?page=admin_products');
        exit;
    }

    public function storeVariant(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $itemId = (int)($_POST['item_id'] ?? 0);
            $name = trim((string)($_POST['variant_name'] ?? ''));
            $price = (float)($_POST['price'] ?? 0);
            $discount = (float)($_POST['discount'] ?? 0);
            $status = trim((string)($_POST['status'] ?? 'Đang bán'));

            if ($itemId > 0 && $name !== '' && $price >= 0) {
                $this->variantModel->create($name, $price, $itemId, $discount, $status);
                $_SESSION['flash_success'] = "Đã thêm biến thể '{$name}'.";
            }
        }
        header('Location: index.php?page=admin_variants');
        exit;
    }

    public function updateVariant(): void
    {
        AdminAuthController::requireAdminRole();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $variantId = (int)($_POST['variant_id'] ?? 0);
            $name = trim((string)($_POST['variant_name'] ?? ''));
            $price = (float)($_POST['price'] ?? 0);
            $discount = (float)($_POST['discount'] ?? 0);
            $status = trim((string)($_POST['status'] ?? 'Đang bán'));

            if ($variantId > 0 && $name !== '') {
                $this->variantModel->update($variantId, $name, $price, $discount, $status);
                $_SESSION['flash_success'] = "Đã cập nhật biến thể #{$variantId}.";
            }
        }
        header('Location: index.php?page=admin_variants');
        exit;
    }

    public function deleteVariant(): void
    {
        AdminAuthController::requireAdminRole();
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            try {
                $this->variantModel->delete($id);
                $_SESSION['flash_success'] = "Đã xóa biến thể #{$id}.";
            } catch (Throwable $e) {
                $_SESSION['flash_error'] = 'Không thể xóa biến thể đã có trong đơn hàng. Hãy đổi sang Hết hàng.';
            }
        }
        header('Location: index.php?page=admin_variants');
        exit;
    }
}