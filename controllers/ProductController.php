<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Products.php';
require_once __DIR__ . '/../models/Categories.php';

class ProductController
{
    private Products $productModel;
    private Categories $categoryModel;

    public function __construct()
    {
        $this->productModel = new Products();
        $this->categoryModel = new Categories();
    }

    /*
    |--------------------------------------------------------------------------
    | 1. HÀM HỖ TRỢ
    |--------------------------------------------------------------------------
    */

    /**
     * Đảm bảo session đã được khởi tạo.
     */
    private function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Chuyển hướng và kết thúc request.
     */
    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Chuẩn hóa dữ liệu sản phẩm để tương thích với views/home.php.
     *
     * Products trả về các tên cột từ database:
     * item_id, item_name, image_url...
     *
     * View hiện tại sử dụng:
     * id, name, image...
     */
    private function mapProductData(array $item): array
    {
        $item['id'] = (int) (
            $item['item_id'] ??
            $item['id'] ??
            0
        );

        $item['name'] = (string) (
            $item['item_name'] ??
            $item['name'] ??
            ''
        );

        $item['image'] = (string) (
            $item['image_url'] ??
            $item['image'] ??
            ''
        );

        $item['category_name'] = (string) (
            $item['category_name'] ??
            'Thực đơn'
        );

        $item['min_price'] = (float) (
            $item['min_price'] ??
            $item['price'] ??
            0
        );

        $item['max_price'] = (float) (
            $item['max_price'] ??
            $item['min_price']
        );

        $item['original_max_price'] = (float) (
            $item['original_max_price'] ??
            $item['max_price']
        );

        $item['max_discount'] = (float) (
            $item['max_discount'] ??
            0
        );

        return $item;
    }

    /**
     * Chuẩn hóa danh sách sản phẩm.
     */
    private function mapProductList(array $items): array
    {
        return array_map(
            fn(array $item): array => $this->mapProductData($item),
            $items
        );
    }

    /**
     * Lấy các combo đang hoạt động để hiển thị banner trang chủ.
     *
     * Model hiện tại chỉ có getActiveCombosByItemId(),
     * vì vậy ta lấy combo từ danh sách sản phẩm và loại bỏ trùng lặp.
     */
    private function getHomepageCombos(array $products): array
    {
        $combos = [];

        // Giới hạn số sản phẩm để tránh truy vấn quá nhiều.
        $products = array_slice($products, 0, 12);

        foreach ($products as $product) {
            $itemId = (int) ($product['item_id'] ?? 0);

            if ($itemId <= 0) {
                continue;
            }

            $itemCombos = $this->productModel
                ->getActiveCombosByItemId($itemId);

            foreach ($itemCombos as $combo) {
                $comboId = (int) ($combo['combo_id'] ?? 0);

                if ($comboId <= 0 || isset($combos[$comboId])) {
                    continue;
                }

                $combo['image_url'] = (string) (
                    $product['image_url'] ?? ''
                );

                $combos[$comboId] = $combo;
            }
        }

        return array_values($combos);
    }

    /**
     * Tạo danh sách danh mục hiển thị trên thanh điều hướng / drawer.
     */
    private function buildCategoryChips(?int $activeCategoryId = null): array
    {
        $chips = [
            [
                'href' => 'index.php?page=home',
                'active' => ($activeCategoryId === 0),
                'label' => 'Tất cả',
            ],
        ];

        foreach ($this->categoryModel->getActive() as $cat) {
            $catId = (int)($cat['category_id'] ?? 0);
            if ($catId <= 0) {
                continue;
            }

            $chips[] = [
                'href' => 'index.php?page=filter&category_id=' . $catId,
                'active' => ($activeCategoryId === $catId),
                'label' => (string)($cat['category_name'] ?? ''),
            ];
        }

        return $chips;
    }

    /**
     * Render trang chủ với các biến dữ liệu thống nhất.
     */
    private function renderHome(array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/home.php';
    }

    /*
    |--------------------------------------------------------------------------
    | 2. TRANG CHỦ - MENU
    |--------------------------------------------------------------------------
    |
    | Route:
    | index.php?page=home
    | index.php?page=order (nếu router đang trỏ về index)
    */

    public function index(): void
    {
        $this->ensureSession();

        $orderContext = $_SESSION['order_context'] ?? [];

        if (!is_array($orderContext)) {
            $orderContext = [];
        }

        // Lấy toàn bộ sản phẩm đang được phép hiển thị.
        $rawProducts = $this->productModel->getAll(true);

        // Sản phẩm mới.
        $newProducts = $this->mapProductList($rawProducts);

        // Sản phẩm giảm giá.
        $promoProducts = $this->mapProductList(
            $this->productModel->getDiscountedProducts(8)
        );

        // Sản phẩm bán chạy.
        $bestsellers = $this->mapProductList(
            $this->productModel->getBestSellers(8)
        );

        // Combo đang hoạt động.
        $activeCombos = $this->getHomepageCombos($rawProducts);

        $this->renderHome([
            'orderContext' => $orderContext,
            'newProducts' => $newProducts,
            'promoProducts' => $promoProducts,
            'bestsellers' => $bestsellers,
            'activeCombos' => $activeCombos,
            'categoryChips' => $this->buildCategoryChips(0),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. CHI TIẾT SẢN PHẨM
    |--------------------------------------------------------------------------
    |
    | Route:
    | index.php?page=detail&item_id=1
    */

    public function detail(): void
    {
        $this->ensureSession();

        $itemId = (int) (
            $_GET['item_id'] ??
            $_GET['id'] ??
            0
        );

        if ($itemId <= 0) {
            $this->redirect('index.php?page=home');
        }

        $rawProduct = $this->productModel->getById($itemId);

        if (!$rawProduct) {
            $this->redirect('index.php?page=home');
        }

        // Chuẩn hóa thông tin sản phẩm.
        $product = $this->mapProductData($rawProduct);

        // Các biến thể đang bán.
        $variants = $rawProduct['variants'] ?? [];

        // Combo áp dụng cho sản phẩm.
        $activeCombos = $rawProduct['active_combos'] ?? [];

        // Các lựa chọn bổ sung.
        $optionsList = $rawProduct['options_list'] ?? [];

        // Giữ alias để view cũ có thể sử dụng.
        $item = $product;
        $orderContext = $_SESSION['order_context'] ?? [];

        if (!is_array($orderContext)) {
                $orderContext = [];
        }
        $categoryChips = $this->buildCategoryChips();
        require __DIR__ . '/../views/detail.php';
    }

    /*
    |--------------------------------------------------------------------------
    | 4. LỌC SẢN PHẨM THEO DANH MỤC
    |--------------------------------------------------------------------------
    |
    | Route:
    | index.php?page=filter&category_id=1
    */

    public function filterByCategory(): void
    {
        $this->ensureSession();

        $orderContext = $_SESSION['order_context'] ?? [];

        if (!is_array($orderContext)) {
            $orderContext = [];
        }

        $categoryId = (int) (
            $_GET['category_id'] ??
            $_GET['id'] ??
            0
        );

        $rawProducts = [];

        if ($categoryId > 0) {
            $rawProducts = $this->productModel
                ->getByCategory($categoryId);
        }

        $newProducts = $this->mapProductList($rawProducts);

        // Không hiển thị các khu vực không liên quan khi đang lọc.
        $promoProducts = [];
        $bestsellers = [];
        $activeCombos = [];

        $this->renderHome([
            'orderContext' => $orderContext,
            'newProducts' => $newProducts,
            'promoProducts' => $promoProducts,
            'bestsellers' => $bestsellers,
            'activeCombos' => $activeCombos,
            'categoryChips' => $this->buildCategoryChips($categoryId > 0 ? $categoryId : 0),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. TÌM KIẾM SẢN PHẨM
    |--------------------------------------------------------------------------
    |
    | Route:
    | index.php?page=search&keyword=coffee
    */

    public function search(): void
    {
        $this->ensureSession();

        $orderContext = $_SESSION['order_context'] ?? [];

        if (!is_array($orderContext)) {
            $orderContext = [];
        }

        $keyword = trim((string) (
            $_GET['keyword'] ??
            $_GET['q'] ??
            ''
        ));

        $rawProducts = [];

        if ($keyword !== '') {
            $rawProducts = $this->productModel->search($keyword);
        }

        $newProducts = $this->mapProductList($rawProducts);

        // Không hiển thị các khu vực không liên quan khi đang tìm kiếm.
        $promoProducts = [];
        $bestsellers = [];
        $activeCombos = [];

        $this->renderHome([
            'orderContext' => $orderContext,
            'newProducts' => $newProducts,
            'promoProducts' => $promoProducts,
            'bestsellers' => $bestsellers,
            'activeCombos' => $activeCombos,
            'categoryChips' => $this->buildCategoryChips(),
        ]);
    }
}