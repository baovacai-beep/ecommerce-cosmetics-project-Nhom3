<?php
declare(strict_types=1);

/**
 * ============================================================================
 * BAKEMATE E-COMMERCE SYSTEM - ADMIN CONTROLLER
 * Trung tâm điều khiển Quản trị viên (Unified Admin RBAC, JSON CSRF):
 *   1. Tổng quan & Biểu đồ doanh thu đã thanh toán
 *   2. Quản lý Đơn hàng & Duyệt yêu cầu hủy đơn hoàn kho
 *   3. Quản lý Sản phẩm, Đa biến thể, SKU & Tồn kho
 *   4. Quản lý Công thức làm bánh & Kiểm thử Smart Recipe-to-Cart
 *   5. Quản lý Voucher khuyến mãi & Giảm giá
 *   6. Quản trị Bài viết & Blog CMS
 *   7. Kiểm duyệt Đánh giá sản phẩm
 *   8. Xử lý Tin nhắn Phản hồi & Liên hệ Khách hàng
 *   9. Cấu hình Trợ lý AI Chatbot
 *  10. Quản lý Tài khoản & Nhật ký bảo mật
 * ============================================================================
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class AdminController extends Controller
{
    private function logAdminAction(?array $actor, string $eventType, string $detail, ?string $targetEmail = null): void
    {
        try {
            $this->model('UserModel')->logSecurity(
                $actor ? (int) ($actor['id'] ?? 0) ?: null : null,
                $targetEmail ?? ($actor['email'] ?? null),
                $eventType,
                $detail
            );
        } catch (Throwable) {
        }
    }

    public function index(): void
    {
        $orderModel = $this->model('OrderModel');
        $productModel = $this->model('ProductModel');
        $recipeModel = $this->model('RecipeModel');
        $userModel = $this->model('UserModel');
        $contentModel = $this->model('ContentModel');

        $orders = $orderModel->getFilteredOrders();
        $cancelRequests = $this->extractCancelRequests($orders);
        $chatbotService = new ChatbotService();
        $cbCfg = $chatbotService->getEffectiveConfig($contentModel);
        $filterMeta = $productModel->getCategoryHierarchy();

        $this->view('pages/admin', [
            'pageTitle' => 'Trung tâm Quản trị | BakeMate',
            'activeNav' => 'admin',
            'stats' => $contentModel->getDashboardStats('all'),
            'orders' => $orders,
            'cancelRequests' => $cancelRequests,
            'products' => $productModel->getAdminCatalogWithVariants(),
            'categories' => $filterMeta['categories'] ?? [],
            'subcategories' => $filterMeta['subcategories'] ?? [],
            'recipes' => $recipeModel->getAdminRecipesWithLinkHealth(),
            'coupons' => $contentModel->getAllCoupons(),
            'blogPosts' => $contentModel->getBlogPosts('all', '', true),
            'reviews' => $contentModel->getAllReviews(),
            'users' => $userModel->getAllUsers(),
            'securityLogsData' => $userModel->getSecurityLogsFiltered([], 1, 20),
            'contacts' => $contentModel->getAllContacts(),
            'chatbotSettings' => [
                'enabled' => (bool) $cbCfg['enabled'],
                'provider' => (string) $cbCfg['provider'],
                'fallback_to_gemini' => (bool) $cbCfg['fallback_to_gemini'],
                'hf_model' => (string) $cbCfg['hf_model'],
                'gemini_model' => (string) $cbCfg['gemini_model'],
                'system_note' => (string) $cbCfg['system_note'],
                'hf_configured' => !empty($cbCfg['hf_configured']),
                'gemini_configured' => !empty($cbCfg['gemini_configured']),
                'updated_at' => $cbCfg['updated_at'],
            ],
        ]);
    }

    private function extractCancelRequests(array $orders): array
    {
        $out = [];
        foreach ($orders as $o) {
            if (!empty($o['cancel_request'])) {
                $req = $o['cancel_request'];
                $req['order_code'] = $o['order_code'];
                $req['customer_name'] = $o['customer_name'];
                $req['customer_phone'] = $o['customer_phone'];
                $req['total_amount'] = $o['total_amount'];
                $req['payment_status'] = $o['payment_status'];
                $req['payment_method'] = $o['payment_method'];
                $req['order_status'] = $o['status'];
                $out[] = $req;
            }
        }
        return $out;
    }

    public function ajaxDashboardStats(): void
    {
        Rbac::requireRolesJson(['admin']);
        $range = trim((string) ($_GET['range'] ?? 'all'));
        if (!in_array($range, ['today', '7d', '30d', 'all', 'custom'], true)) {
            $range = 'all';
        }
        $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
        $dateTo = trim((string) ($_GET['date_to'] ?? ''));
        if ($range === 'custom') {
            foreach ([$dateFrom, $dateTo] as $date) {
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!$parsed || $parsed->format('Y-m-d') !== $date) {
                    $this->jsonResponse('error', 422, [], 'Vui lòng nhập ngày hợp lệ.');
                }
            }
            if ($dateFrom > $dateTo) {
                $this->jsonResponse('error', 422, [], 'Ngày bắt đầu phải trước hoặc trùng ngày kết thúc.');
            }
        }
        $stats = $this->model('ContentModel')->getDashboardStats($range, $dateFrom ?: null, $dateTo ?: null);
        $this->jsonResponse('success', 200, ['stats' => $stats], 'OK');
    }

    public function ajaxOrderDetail(): void
    {
        Rbac::requireRolesJson(['admin']);
        $orderId = (int) ($_GET['order_id'] ?? 0);
        if ($orderId <= 0) {
            $this->jsonResponse('error', 400, [], 'Mã đơn hàng không hợp lệ.');
        }
        $order = $this->model('OrderModel')->getOrderDetailAdmin($orderId);
        if (!$order) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy đơn hàng.');
        }
        $this->jsonResponse('success', 200, ['order' => $order], 'OK');
    }

    public function ajaxUpdateOrderStatus(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $orderId = (int) ($in['order_id'] ?? 0);
        $status = trim((string) ($in['status'] ?? ''));
        $note = trim((string) ($in['note'] ?? ''));
        $res = $this->model('OrderModel')->updateOrderStatus($orderId, $status, $actor, $note);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_order_status', "Cập nhật đơn #{$orderId} sang trạng thái {$status}");
        }
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 422, $res, $res['message']);
    }

    public function ajaxVerifyPayment(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $orderId = (int) ($in['order_id'] ?? 0);
        $res = $this->model('OrderModel')->markOrderPaid($orderId, null, $actor);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_payment_verify', "Xác nhận đã thu tiền đơn #{$orderId}");
        }
        $this->jsonResponse(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? 200 : 422, $res, $res['message']);
    }

    public function ajaxHandleCancelRequest(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $reqId = (int) ($in['request_id'] ?? 0);
        $decision = trim((string) ($in['decision'] ?? 'reject'));
        $adminNote = trim((string) ($in['admin_note'] ?? ''));

        $res = $this->model('OrderModel')->handleCancelRequest($reqId, $decision, $adminNote, $actor);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_cancel_request', "Xử lý yêu cầu hủy đơn #{$reqId}: {$decision}");
        }
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 422, [], $res['message']);
    }

    public function ajaxSaveProduct(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();

        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMaxBytes = UploadService::parseIniBytes((string) ini_get('post_max_size'));
        if ($contentLength > 0 && $postMaxBytes > 0 && $contentLength > $postMaxBytes && empty($_POST) && empty($_FILES)) {
            $maxMb = round($postMaxBytes / 1048576, 1);
            $this->jsonResponse('error', 413, [], "Tổng dung lượng dữ liệu và ảnh tải lên vượt quá giới hạn máy chủ ({$maxMb}MB). Hãy tải ít ảnh hơn hoặc chia làm nhiều lần lưu.");
        }

        $in = $this->jsonInput();
        $isMultipart = !empty($_POST) || !empty($_FILES);
        $src = $isMultipart ? $_POST : $in;

        $maxAggregateBytes = UploadService::maxAggregateUploadBytes();
        $uploadedImages = [];
        $cleanupUploaded = static function (array $paths): void {
            foreach ($paths as $p) {
                UploadService::deleteUploadedPath((string) $p);
            }
        };

        if (!empty($_FILES['product_images']['name']) && is_array($_FILES['product_images']['name'])) {
            $countFiles = count($_FILES['product_images']['name']);
            $nonEmptyFiles = [];
            $aggregateBytes = 0;
            for ($i = 0; $i < $countFiles; $i++) {
                if (empty($_FILES['product_images']['name'][$i])) {
                    continue;
                }
                $size = max(0, (int) ($_FILES['product_images']['size'][$i] ?? 0));
                $aggregateBytes += $size;
                $nonEmptyFiles[] = [
                    'name' => $_FILES['product_images']['name'][$i],
                    'type' => $_FILES['product_images']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['product_images']['tmp_name'][$i] ?? '',
                    'error' => $_FILES['product_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $size,
                ];
            }
            if (count($nonEmptyFiles) > 8) {
                $this->jsonResponse('error', 422, [], 'Chỉ được tải tối đa 8 hình ảnh cho mỗi sản phẩm trong một lần lưu.');
            }
            if ($aggregateBytes > $maxAggregateBytes) {
                $aggMb = round($maxAggregateBytes / 1048576, 1);
                $this->jsonResponse('error', 422, [], "Tổng dung lượng các ảnh tải lên trong một lần không được vượt quá {$aggMb}MB. Hãy chọn ít ảnh hơn hoặc lưu theo từng đợt.");
            }
            foreach ($nonEmptyFiles as $singleFile) {
                $up = UploadService::storeImage($singleFile, 'products');
                if (!$up['ok']) {
                    $cleanupUploaded($uploadedImages);
                    $this->jsonResponse('error', 422, [], $up['error']);
                }
                $uploadedImages[] = $up['path'];
            }
        } elseif (!empty($_FILES['product_image']['name'])) {
            $up = UploadService::storeImage($_FILES['product_image'], 'products');
            if (!$up['ok']) {
                $this->jsonResponse('error', 422, [], $up['error']);
            }
            $uploadedImages[] = $up['path'];
        }

        $variants = null;
        if (!empty($src['variants_json'])) {
            $decoded = json_decode((string) $src['variants_json'], true);
            if (is_array($decoded)) {
                $variants = $decoded;
            }
        } elseif (!empty($src['variants']) && is_array($src['variants'])) {
            $variants = $src['variants'];
        }

        $existingImages = null;
        if (array_key_exists('existing_images_json', $src)) {
            $rawImgs = trim((string) $src['existing_images_json']);
            if ($rawImgs !== '') {
                $decodedImgs = json_decode($rawImgs, true);
                if (!is_array($decodedImgs) || json_last_error() !== JSON_ERROR_NONE) {
                    $cleanupUploaded($uploadedImages);
                    $this->jsonResponse('error', 422, [], 'Dữ liệu danh sách hình ảnh hiện có không hợp lệ.');
                }
                $existingImages = $decodedImgs;
            }
        } elseif (array_key_exists('existing_images', $src)) {
            if (!is_array($src['existing_images'])) {
                $cleanupUploaded($uploadedImages);
                $this->jsonResponse('error', 422, [], 'Dữ liệu danh sách hình ảnh hiện có không hợp lệ.');
            }
            $existingImages = $src['existing_images'];
        }

        $imageOrder = null;
        if (array_key_exists('image_order_json', $src)) {
            $rawOrder = trim((string) $src['image_order_json']);
            if ($rawOrder !== '') {
                $decodedOrder = json_decode($rawOrder, true);
                if (!is_array($decodedOrder) || json_last_error() !== JSON_ERROR_NONE) {
                    $cleanupUploaded($uploadedImages);
                    $this->jsonResponse('error', 422, [], 'Dữ liệu thứ tự bộ sưu tập ảnh không hợp lệ.');
                }
                $imageOrder = $decodedOrder;
            }
        } elseif (array_key_exists('image_order', $src)) {
            if (!is_array($src['image_order'])) {
                $cleanupUploaded($uploadedImages);
                $this->jsonResponse('error', 422, [], 'Dữ liệu thứ tự bộ sưu tập ảnh không hợp lệ.');
            }
            $imageOrder = $src['image_order'];
        }

        $specs = null;
        if (isset($src['specs_json'])) {
            $decodedSpecs = json_decode((string) $src['specs_json'], true);
            if (is_array($decodedSpecs)) {
                $specs = $decodedSpecs;
            }
        } elseif (isset($src['specs']) && is_array($src['specs'])) {
            $specs = $src['specs'];
        }

        $payload = [
            'id' => (int) ($src['id'] ?? 0),
            'name' => (string) ($src['name'] ?? ''),
            'category_name' => (string) ($src['category_name'] ?? 'Nguyên liệu'),
            'brand_name' => (string) ($src['brand_name'] ?? 'BakeMate'),
            'origin' => (string) ($src['origin'] ?? 'Việt Nam'),
            'unit_label' => (string) ($src['unit_label'] ?? ''),
            'packaging_label' => (string) ($src['packaging_label'] ?? 'Tiêu chuẩn'),
            'price' => (int) ($src['price'] ?? 0),
            'old_price' => (int) ($src['old_price'] ?? 0),
            'stock_qty' => (int) ($src['stock_qty'] ?? 0),
            'stock_status' => (string) ($src['stock_status'] ?? 'in_stock'),
            'description' => (string) ($src['description'] ?? ''),
            'is_perishable' => Model::parseBoolFlag($src['is_perishable'] ?? false, false),
            'is_new' => Model::parseBoolFlag($src['is_new'] ?? false, false),
            'is_featured' => Model::parseBoolFlag($src['is_featured'] ?? false, false),
            'is_hidden' => Model::parseBoolFlag($src['is_hidden'] ?? false, false),
            'image_path' => trim((string) ($src['image_path'] ?? '')),
            'uploaded_images' => $uploadedImages,
        ];
        if ($variants !== null) {
            $payload['variants'] = $variants;
        }
        if ($existingImages !== null) {
            $payload['existing_images'] = $existingImages;
        }
        if ($imageOrder !== null) {
            $payload['image_order'] = $imageOrder;
        }
        if ($specs !== null) {
            $payload['specs'] = $specs;
        }

        $dbCommitted = false;
        try {
            if (array_key_exists('id', $src)) {
                $payload['id'] = $this->catalogInteger($src, 'id');
            }
            if (array_key_exists('category_id', $src)) {
                $payload['category_id'] = $this->catalogInteger($src, 'category_id', 1);
            }
            if (array_key_exists('subcategory_ids_json', $src)) {
                $raw = $src['subcategory_ids_json'];
                $groups = is_string($raw) ? json_decode($raw) : null;
                if (!is_array($groups)) {
                    throw new InvalidArgumentException('Danh sách nhóm sản phẩm không hợp lệ.');
                }
                $payload['subcategory_ids'] = $groups;
            } elseif (array_key_exists('subcategory_ids', $src)) {
                if (!is_array($src['subcategory_ids'])) {
                    throw new InvalidArgumentException('Danh sách nhóm sản phẩm không hợp lệ.');
                }
                $payload['subcategory_ids'] = $src['subcategory_ids'];
            }
            $res = $this->model('ProductModel')->saveAdminProduct($payload);
            $dbCommitted = true;
            try {
                $this->logAdminAction($actor, 'admin_save_product', "Lưu sản phẩm #{$res['id']}: {$payload['name']}");
            } catch (Throwable) {
            }
            $this->jsonResponse('success', 200, $res, $res['message']);
        } catch (InvalidArgumentException $e) {
            if (!$dbCommitted) {
                $cleanupUploaded($uploadedImages);
            }
            $this->jsonResponse('error', 422, [], $e->getMessage());
        } catch (Throwable $e) {
            if (!$dbCommitted) {
                $cleanupUploaded($uploadedImages);
            }
            error_log('AdminController::ajaxSaveProduct failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            $this->jsonResponse('error', 500, [], 'Không thể lưu sản phẩm lúc này. Vui lòng thử lại sau.');
        }
    }

    private function catalogInteger(array $input, string $field, int $min = 0, int $max = 4294967295): int
    {
        $raw = $input[$field] ?? null;
        $value = is_int($raw) || is_string($raw)
            ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]])
            : false;
        if ($value === false) {
            throw new InvalidArgumentException('Mã hoặc giá trị số không hợp lệ.');
        }
        return $value;
    }

    private function manageCatalog(string $event, callable $update, string $message): never
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        try {
            $id = $update($this->model('ProductModel'), $this->jsonInput());
            $this->logAdminAction($actor, $event, "{$message} #{$id}");
            $this->jsonResponse('success', 200, ['id' => $id], $message);
        } catch (InvalidArgumentException $error) {
            $this->jsonResponse('error', 422, [], $error->getMessage());
        } catch (Throwable $error) {
            error_log('AdminController catalog write failed [' . get_class($error) . ' code=' . $error->getCode() . ']');
            $this->jsonResponse('error', 500, [], 'Không thể cập nhật danh mục hoặc sản phẩm lúc này. Vui lòng thử lại.');
        }
    }

    public function ajaxSaveCategory(): void
    {
        $this->manageCatalog('admin_save_category', function (ProductModel $model, array $input): int {
            $kind = $input['kind'] ?? null;
            $name = $input['name'] ?? null;
            $description = $input['description'] ?? '';
            if (!in_array($kind, ['category', 'group'], true) || !is_string($name) || !is_string($description)) {
                throw new InvalidArgumentException('Thông tin danh mục không hợp lệ.');
            }
            $isGroup = $kind === 'group';
            return $model->saveCategory(
                $isGroup,
                $this->catalogInteger($input, 'id'),
                $name,
                $this->catalogInteger($input, 'sort_order'),
                $isGroup ? $this->catalogInteger($input, 'category_id', 1) : null,
                $isGroup ? '' : $description
            );
        }, 'Đã lưu danh mục.');
    }

    public function ajaxDeleteCategory(): void
    {
        $this->manageCatalog('admin_delete_category', function (ProductModel $model, array $input): int {
            $kind = $input['kind'] ?? null;
            if (!in_array($kind, ['category', 'group'], true)) {
                throw new InvalidArgumentException('Loại danh mục không hợp lệ.');
            }
            $id = $this->catalogInteger($input, 'id', 1);
            $model->deleteCategory($kind === 'group', $id);
            return $id;
        }, 'Đã xóa danh mục.');
    }

    public function ajaxDeleteProduct(): void
    {
        $this->manageCatalog('admin_delete_product', function (ProductModel $model, array $input): int {
            $id = $this->catalogInteger($input, 'product_id', 1);
            $model->deleteAdminProduct($id);
            return $id;
        }, 'Đã xóa sản phẩm.');
    }

    public function ajaxSavePromotion(): void
    {
        $this->manageCatalog('admin_save_promotion', function (ProductModel $model, array $input): int {
            $id = $this->catalogInteger($input, 'product_id', 1);
            $end = ($input['operation'] ?? null) === 'end';
            if (!$end && ($input['operation'] ?? null) !== 'save') {
                throw new InvalidArgumentException('Thao tác ưu đãi không hợp lệ.');
            }
            $model->saveVariantPromotion(
                $id,
                $this->catalogInteger($input, 'option_index', 0, 255),
                $end ? null : $this->catalogInteger($input, 'regular_price', 1),
                $end ? null : $this->catalogInteger($input, 'sale_price', 1),
                $this->catalogInteger($input, 'expected_price'),
                $this->catalogInteger($input, 'expected_old_price')
            );
            return $id;
        }, 'Đã cập nhật ưu đãi sản phẩm.');
    }

    public function ajaxToggleProductVisibility(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $productId = (int) ($in['product_id'] ?? 0);
        $res = $this->model('ProductModel')->toggleVisibility($productId);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_toggle_product', "Đổi trạng thái hiển thị sản phẩm #{$productId}");
        }
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 404, $res, $res['message']);
    }

    public function ajaxUpdateVariantStock(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();

        $rawProductId = $in['product_id'] ?? null;
        $rawOption = $in['option_index'] ?? null;
        $rawStock = $in['stock_qty'] ?? null;
        $hasExpected = array_key_exists('expected_qty', $in);
        $rawExpected = $hasExpected ? $in['expected_qty'] : null;

        $productId = is_bool($rawProductId) ? false : filter_var($rawProductId, FILTER_VALIDATE_INT);
        $optionIndex = is_bool($rawOption) ? false : filter_var($rawOption, FILTER_VALIDATE_INT);
        $stockQty = is_bool($rawStock) ? false : filter_var($rawStock, FILTER_VALIDATE_INT);
        $expectedQty = $hasExpected
            ? (is_bool($rawExpected) ? false : filter_var($rawExpected, FILTER_VALIDATE_INT))
            : null;

        if ($productId === false || $productId <= 0 || $optionIndex === false || $optionIndex < 0 || $optionIndex > 255) {
            $this->jsonResponse('error', 422, [], 'Thiếu thông tin biến thể cần cập nhật tồn kho.');
        }
        if (
            $stockQty === false || $stockQty < 0 || $stockQty > 4294967295
            || $expectedQty === false || ($expectedQty !== null && ($expectedQty < 0 || $expectedQty > 4294967295))
        ) {
            $this->jsonResponse('error', 422, [], 'Số lượng tồn kho mới phải là số nguyên không âm trong giới hạn cho phép.');
        }

        $note = trim((string) ($in['note'] ?? ''));
        if (mb_strlen($note, 'UTF-8') > 500) {
            $this->jsonResponse('error', 422, [], 'Ghi chú điều chỉnh tồn kho tối đa 500 ký tự.');
        }

        $res = $this->model('ProductModel')->updateVariantStock(
            (int) $productId,
            (int) $optionIndex,
            (int) $stockQty,
            (int) $actor['id'],
            (string) $actor['full_name'],
            $note,
            $expectedQty !== null ? (int) $expectedQty : null
        );
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_stock_adjust', "Cập nhật tồn kho SP #{$productId} (opt={$optionIndex}): {$res['old_qty']} -> {$res['stock_qty']}");
        }
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 422, $res, $res['message']);
    }

    public function ajaxStockHistory(): void
    {
        Rbac::requireRolesJson(['admin']);
        $productId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT);
        $optionIndex = filter_var($_GET['option_index'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId <= 0 || $optionIndex === false || $optionIndex < 0 || $optionIndex > 255) {
            $this->jsonResponse('error', 422, [], 'Biến thể không hợp lệ.');
        }
        $history = $this->model('ProductModel')->getStockHistory($productId, $optionIndex);
        $this->jsonResponse('success', 200, ['history' => $history], 'OK');
    }

    public function ajaxGetRecipeDetail(): void
    {
        Rbac::requireRolesJson(['admin']);
        $recipeId = (int) ($_GET['recipe_id'] ?? 0);
        if ($recipeId <= 0) {
            $this->jsonResponse('error', 400, [], 'Mã công thức không hợp lệ.');
        }
        $recipe = $this->model('RecipeModel')->getRecipeForAdminEdit($recipeId);
        if (!$recipe) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy công thức.');
        }
        $this->jsonResponse('success', 200, ['recipe' => $recipe], 'OK');
    }

    public function ajaxPreviewRecipeCalc(): void
    {
        Rbac::requireRolesJson(['admin']);
        $recipeId = (int) ($_GET['recipe_id'] ?? 0);
        $servings = max(1, min(50, (int) ($_GET['servings'] ?? 1)));
        if ($recipeId <= 0) {
            $this->jsonResponse('error', 400, [], 'Mã công thức không hợp lệ.');
        }
        $detail = $this->model('RecipeModel')->getRecipeDetail($recipeId, $servings, null);
        if (!$detail) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy công thức.');
        }
        $this->jsonResponse('success', 200, [
            'recipe' => [
                'id' => (int) $detail['id'],
                'title' => (string) $detail['title'],
                'default_servings' => (int) $detail['default_servings'],
                'current_servings' => (int) $detail['current_servings'],
                'servings_unit' => (string) $detail['servings_unit'],
                'ingredients' => $detail['ingredients'],
                'tools' => $detail['tools'],
                'estimated_ingredients_cost' => (int) $detail['estimated_ingredients_cost'],
                'estimated_tools_cost' => (int) $detail['estimated_tools_cost'],
            ],
        ], 'OK');
    }

    public function ajaxSaveRecipe(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();

        $in = $this->jsonInput();
        $isMultipart = !empty($_POST) || !empty($_FILES);
        $payload = $isMultipart ? $_POST : $in;

        if (!empty($_POST['recipe_json'])) {
            $decoded = json_decode((string) $_POST['recipe_json'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        if (!empty($_FILES['recipe_image']['name'])) {
            $up = UploadService::storeImage($_FILES['recipe_image'], 'recipes');
            if (!$up['ok']) {
                $this->jsonResponse('error', 422, [], $up['error']);
            }
            $payload['image_path'] = $up['path'];
        }

        try {
            $res = $this->model('RecipeModel')->saveAdminRecipe($payload);
            $this->logAdminAction($actor, 'admin_save_recipe', "Lưu công thức #{$res['id']}: " . ($payload['title'] ?? ''));
            $this->jsonResponse('success', 200, $res, $res['message']);
        } catch (InvalidArgumentException $e) {
            $this->jsonResponse('error', 422, [], $e->getMessage());
        } catch (Throwable $e) {
            error_log('AdminController::ajaxSaveRecipe failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            $this->jsonResponse('error', 500, [], 'Không thể lưu công thức lúc này. Vui lòng thử lại sau.');
        }
    }

    public function ajaxToggleRecipeVisibility(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $recipeId = (int) ($in['recipe_id'] ?? 0);
        $res = $this->model('RecipeModel')->toggleRecipeVisibility($recipeId);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_toggle_recipe', "Đổi trạng thái công khai công thức #{$recipeId}");
        }
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 404, $res, $res['message']);
    }

    public function ajaxDeleteRecipe(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $recipeId = (int) ($in['recipe_id'] ?? 0);
        $ok = $this->model('RecipeModel')->deleteRecipe($recipeId);
        if ($ok) {
            $this->logAdminAction($actor, 'admin_delete_recipe', "Xóa công thức #{$recipeId}");
        }
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 400, [], $ok ? 'Đã xóa công thức.' : 'Không thể xóa công thức.');
    }

    public function ajaxSaveCoupon(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('ContentModel')->saveCoupon($in);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_save_coupon', 'Lưu voucher: ' . strtoupper(trim((string) ($in['code'] ?? ''))));
        }
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 422, [], $res['message']);
    }

    public function ajaxToggleCoupon(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $couponId = (int) ($in['coupon_id'] ?? 0);
        $ok = $this->model('ContentModel')->toggleCoupon($couponId);
        if ($ok) {
            $this->logAdminAction($actor, 'admin_toggle_coupon', "Đổi trạng thái voucher #{$couponId}");
        }
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 404, [], $ok ? 'Đã đổi trạng thái mã ưu đãi.' : 'Không tìm thấy mã ưu đãi.');
    }

    public function ajaxSaveBlogPost(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $payload = (!empty($_POST) || !empty($_FILES)) ? $_POST : $in;

        if (!empty($_FILES['blog_image']['name'])) {
            $up = UploadService::storeImage($_FILES['blog_image'], 'blog');
            if (!$up['ok']) {
                $this->jsonResponse('error', 422, [], $up['error']);
            }
            $payload['image_path'] = $up['path'];
        }

        $res = $this->model('ContentModel')->saveBlogPost($payload);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_save_blog', "Lưu bài viết #{$res['id']}: " . ($payload['title'] ?? ''));
        }
        $this->jsonResponse(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? 200 : 422, $res, $res['message']);
    }

    public function ajaxToggleBlogVisibility(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $postId = (int) ($in['post_id'] ?? 0);
        $res = $this->model('ContentModel')->toggleBlogVisibility($postId);
        if (!empty($res['ok'])) {
            $this->logAdminAction($actor, 'admin_toggle_blog', "Đổi trạng thái bài viết #{$postId}");
        }
        $this->jsonResponse(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? 200 : 404, $res, $res['message']);
    }

    public function ajaxModerateReview(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $reviewId = (int) ($in['review_id'] ?? 0);
        $status = trim((string) ($in['status'] ?? 'approved'));
        $ok = $this->model('ContentModel')->setReviewStatus($reviewId, $status);
        if ($ok) {
            $this->logAdminAction($actor, 'admin_moderate_review', "Cập nhật hiển thị đánh giá #{$reviewId} -> {$status}");
        }
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 422, [], $ok ? 'Đã cập nhật hiển thị đánh giá.' : 'Không thể cập nhật hiển thị đánh giá.');
    }

    public function ajaxToggleUserLock(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('UserModel')->toggleLock((int) ($in['user_id'] ?? 0), (int) $actor['id']);
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 400, $res, $res['message']);
    }

    public function ajaxCreatePrivilegedUser(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $fullName = trim((string) ($in['full_name'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $phone = trim((string) ($in['phone'] ?? ''));
        $password = (string) ($in['password'] ?? '');
        $confirmPassword = (string) ($in['confirm_password'] ?? '');
        $role = trim((string) ($in['role'] ?? 'staff'));

        if (mb_strlen($fullName, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập họ tên (tối thiểu 2 ký tự), email hợp lệ và mật khẩu tối thiểu 8 ký tự.');
        }
        if ($password !== $confirmPassword) {
            $this->jsonResponse('error', 422, [], 'Mật khẩu xác nhận không trùng khớp.');
        }

        if (!in_array($role, ['admin', 'staff'], true)) {
            $this->jsonResponse('error', 422, [], 'Vai trò không hợp lệ. Chỉ được cấp quyền Admin hoặc Staff.');
        }

        $res = $this->model('UserModel')->createPrivilegedAccount($fullName, $email, $phone, $password, $role, (int) $actor['id']);
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 409, [], $res['message']);
    }

    public function ajaxSecurityLogs(): void
    {
        Rbac::requireRolesJson(['admin']);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(10, min(100, (int) ($_GET['per_page'] ?? 20)));
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'event_type' => trim((string) ($_GET['event_type'] ?? 'all')),
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        ];
        $data = $this->model('UserModel')->getSecurityLogsFiltered($filters, $page, $perPage);
        $this->jsonResponse('success', 200, $data, 'OK');
    }

    public function ajaxContactThread(): void
    {
        Rbac::requireRolesJson(['admin']);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->jsonResponse('error', 405, [], 'Phương thức HTTP không được hỗ trợ.');
        }
        $cid = filter_var($_GET['contact_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($cid === false) {
            $this->jsonResponse('error', 422, [], 'Mã yêu cầu hỗ trợ không hợp lệ.');
        }
        $afterId = filter_var($_GET['after_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $afterId = $afterId !== false ? (int) $afterId : 0;

        $thread = $this->model('ContentModel')->getContactThreadForStaff((int) $cid, $afterId, 100);
        if ($thread === null) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy yêu cầu hỗ trợ.');
        }
        $this->jsonResponse('success', 200, $thread, 'OK');
    }

    public function ajaxSendContactMessage(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $cid = filter_var($in['contact_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($cid === false) {
            $this->jsonResponse('error', 422, [], 'Mã yêu cầu hỗ trợ không hợp lệ.');
        }
        $message = trim((string) ($in['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > 2000) {
            $this->jsonResponse('error', 422, [], 'Nội dung tin nhắn phải từ 1 đến 2.000 ký tự.');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $now = time();
            $hits = array_values(array_filter(
                (array) ($_SESSION['bakemate_admin_chat_hits'] ?? []),
                static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < 60
            ));
            if (count($hits) >= 20) {
                $this->jsonResponse('error', 429, [], 'Bạn gửi tin nhắn quá nhanh. Vui lòng chờ vài giây rồi thử lại.');
            }
            $hits[] = $now;
            $_SESSION['bakemate_admin_chat_hits'] = $hits;
        }

        $res = $this->model('ContentModel')->addContactMessage((int) $cid, $actor, $message, false);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 422), [], (string) $res['message']);
        }
        $this->logAdminAction($actor, 'admin_support_chat', "Gửi tin nhắn hỗ trợ tới liên hệ #{$cid}");
        $this->jsonResponse('success', 200, [
            'message_item' => $res['message_item'],
            'contact' => $res['contact'],
        ], 'Đã gửi tin nhắn hỗ trợ đến khách hàng.');
    }

    public function ajaxReplyContact(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $cid = filter_var($in['contact_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = trim((string) ($in['status'] ?? 'resolved'));
        $reply = trim((string) ($in['reply'] ?? ''));
        if ($cid === false) {
            $this->jsonResponse('error', 422, [], 'Mã yêu cầu hỗ trợ không hợp lệ.');
        }
        if (mb_strlen($reply, 'UTF-8') > 2000) {
            $this->jsonResponse('error', 422, [], 'Ghi chú nội bộ tối đa 2.000 ký tự.');
        }
        $contentModel = $this->model('ContentModel');
        $ok = $contentModel->updateContact((int) $cid, $status, $reply, (int) $actor['id']);
        if ($ok) {
            $this->logAdminAction($actor, 'admin_reply_contact', "Cập nhật trạng thái & ghi chú nội bộ liên hệ #{$cid} ({$status})");
        }
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 422, [
            'contact' => $ok ? $contentModel->getContactById((int) $cid) : null,
        ], $ok ? 'Đã lưu trạng thái xử lý và ghi chú nội bộ.' : 'Không thể lưu liên hệ. Kiểm tra trạng thái hoặc tải lại danh sách.');
    }

    public function ajaxSaveChatbotSettings(): void
    {
        $actor = Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $contentModel = $this->model('ContentModel');
        $contentModel->saveChatbotSettings($in);
        unset($_SESSION['chat_previous_id'], $_SESSION['chat_history']);
        $effective = (new ChatbotService())->getEffectiveConfig($contentModel);
        $this->logAdminAction($actor, 'admin_chatbot_settings', 'Cập nhật cấu hình AI Chatbot (provider=' . $effective['provider'] . ')');
        $this->jsonResponse('success', 200, [
            'settings' => [
                'enabled' => (bool) $effective['enabled'],
                'provider' => (string) $effective['provider'],
                'fallback_to_gemini' => (bool) $effective['fallback_to_gemini'],
                'hf_model' => (string) $effective['hf_model'],
                'gemini_model' => (string) $effective['gemini_model'],
                'system_note' => (string) $effective['system_note'],
                'hf_configured' => !empty($effective['hf_configured']),
                'gemini_configured' => !empty($effective['gemini_configured']),
                'updated_at' => $effective['updated_at'],
            ],
        ], 'Đã cập nhật cấu hình AI Chatbot.');
    }

    public function ajaxTestChatbot(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $contentModel = $this->model('ContentModel');
        $service = new ChatbotService();
        $cfg = $service->getEffectiveConfig($contentModel);

        if (isset($in['provider']) && in_array((string) $in['provider'], ['auto', 'huggingface', 'gemini', 'local'], true)) {
            $cfg['provider'] = (string) $in['provider'];
        }
        if (array_key_exists('fallback_to_gemini', $in)) {
            $cfg['fallback_to_gemini'] = !empty($in['fallback_to_gemini']) && (string) $in['fallback_to_gemini'] !== '0';
        }
        if (!empty($in['hf_model'])) {
            $cfg['hf_model'] = trim((string) $in['hf_model']);
        }
        if (!empty($in['gemini_model'])) {
            $cfg['gemini_model'] = trim((string) $in['gemini_model']);
        }
        if (array_key_exists('system_note', $in)) {
            $cfg['system_note'] = trim((string) $in['system_note']);
        }
        $cfg['enabled'] = true;

        $msg = trim((string) ($in['message'] ?? ''));
        if ($msg === '') {
            $msg = 'Bột mì số 8 giá bao nhiêu và phù hợp làm bánh gì?';
        }

        $res = $service->reply($msg, [], null, $cfg);
        $this->jsonResponse('success', 200, [
            'reply' => (string) ($res['reply'] ?? ''),
            'recommendations' => is_array($res['recommendations'] ?? null) ? array_values($res['recommendations']) : [],
            'mode' => (string) ($res['mode'] ?? 'local_catalog'),
            'provider_used' => (string) ($res['provider_used'] ?? 'local'),
            'model_used' => (string) ($res['model_used'] ?? ''),
            'fallback_reason' => (string) ($res['fallback_reason'] ?? ''),
            'latency_ms' => (int) ($res['latency_ms'] ?? 0),
        ], 'Đã kiểm tra phản hồi AI.');
    }
}
