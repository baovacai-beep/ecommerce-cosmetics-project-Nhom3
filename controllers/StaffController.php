<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class StaffController extends Controller
{
    public function index(): void
    {
        $orderModel = $this->model('OrderModel');
        $productModel = $this->model('ProductModel');
        $contentModel = $this->model('ContentModel');

        $orders = $orderModel->getFilteredOrders();
        $variants = $productModel->getAllVariantsForStaff();
        $contacts = $contentModel->getAllContacts();
        $filterMeta = $productModel->getFilterMetadata();

        $pendingCount = 0;
        $preparingCount = 0;
        foreach ($orders as $o) {
            if (($o['status'] ?? '') === 'pending') {
                $pendingCount++;
            } elseif (($o['status'] ?? '') === 'preparing') {
                $preparingCount++;
            }
        }
        $lowStockCount = 0;
        foreach ($variants as $v) {
            if ((int) $v['stock_qty'] > 0 && (int) $v['stock_qty'] <= 10) {
                $lowStockCount++;
            }
        }
        $newContactCount = 0;
        foreach ($contacts as $c) {
            if (($c['status'] ?? '') === 'new') {
                $newContactCount++;
            }
        }

        $this->view('pages/staff', [
            'pageTitle' => 'Bàn làm việc Nhân viên | BakeMate',
            'activeNav' => 'staff',
            'orders' => $orders,
            'variants' => $variants,
            'categories' => $filterMeta['categories'] ?? [],
            'contacts' => $contacts,
            'staffStats' => [
                'pending_orders' => $pendingCount,
                'preparing_orders' => $preparingCount,
                'low_stock_variants' => $lowStockCount,
                'new_contacts' => $newContactCount,
            ],
        ]);
    }

    public function ajaxOrderDetail(): void
    {
        Rbac::requireRolesJson(['staff', 'admin']);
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
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('OrderModel')->updateOrderStatus(
            (int) ($in['order_id'] ?? 0),
            trim((string) ($in['status'] ?? '')),
            $actor,
            trim((string) ($in['note'] ?? ''))
        );
        if (empty($res['ok'])) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $this->jsonResponse('success', 200, $res, $res['message']);
    }

    public function ajaxVerifyPayment(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('OrderModel')->markOrderPaid((int) ($in['order_id'] ?? 0), null, $actor);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }

    public function ajaxUpdateStock(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();

        $productId = (int) ($in['product_id'] ?? 0);
        $optionIndex = filter_var($in['option_index'] ?? null, FILTER_VALIDATE_INT);
        $stockQty = filter_var($in['stock_qty'] ?? null, FILTER_VALIDATE_INT);
        $expectedQty = array_key_exists('expected_qty', $in) ? filter_var($in['expected_qty'], FILTER_VALIDATE_INT) : null;
        if ($optionIndex === false || $optionIndex < 0) {
            $this->jsonResponse('error', 422, [], 'Thiếu thông tin biến thể (option_index) cần cập nhật tồn kho.');
        }
        if ($stockQty === false || $stockQty < 0 || $expectedQty === false) {
            $this->jsonResponse('error', 422, [], 'Số lượng tồn kho mới phải là số nguyên không âm.');
        }

        $note = trim((string) ($in['note'] ?? ''));

        $res = $this->model('ProductModel')->updateVariantStock(
            $productId,
            $optionIndex,
            $stockQty,
            (int) $actor['id'],
            (string) $actor['full_name'],
            $note,
            $expectedQty
        );
        if (empty($res['ok'])) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $this->jsonResponse('success', 200, $res, $res['message']);
    }

    public function ajaxReplyContact(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $ok = $this->model('ContentModel')->updateContact(
            (int) ($in['contact_id'] ?? 0),
            trim((string) ($in['status'] ?? 'resolved')),
            trim((string) ($in['reply'] ?? '')),
            (int) $actor['id']
        );
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 400, [], $ok ? 'Đã lưu phản hồi hỗ trợ trong hệ thống.' : 'Không thể cập nhật liên hệ.');
    }
}
