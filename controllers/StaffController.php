<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class StaffController extends Controller
{
    private function requireGetJson(): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->jsonResponse('error', 405, [], 'Phương thức HTTP không được hỗ trợ.');
        }
    }

    private function buildStaffStats(array $orders, array $variants, array $contacts): array
    {
        $pendingCount = 0;
        $preparingCount = 0;
        $awaitingDispatch = 0;
        foreach ($orders as $o) {
            if (($o['status'] ?? '') === 'pending') {
                $pendingCount++;
            } elseif (($o['status'] ?? '') === 'preparing') {
                $preparingCount++;
                $awaitingDispatch += array_sum(array_column($o['items'] ?? [], 'quantity'));
            }
        }
        $lowStockCount = 0;
        foreach ($variants as $v) {
            if ((int) ($v['stock_qty'] ?? 0) > 0 && (int) ($v['stock_qty'] ?? 0) <= 10) {
                $lowStockCount++;
            }
        }
        $newContactCount = 0;
        foreach ($contacts as $c) {
            if (($c['status'] ?? '') === 'new') {
                $newContactCount++;
            }
        }

        return [
            'pending_orders' => $pendingCount,
            'preparing_orders' => $preparingCount,
            'awaiting_dispatch_qty' => $awaitingDispatch,
            'low_stock_variants' => $lowStockCount,
            'new_contacts' => $newContactCount,
        ];
    }

    private function loadStaffSnapshot(): array
    {
        $orders = $this->model('OrderModel')->getFilteredOrders();
        $variants = $this->model('ProductModel')->getAllVariantsForStaff();
        $contacts = $this->model('ContentModel')->getAllContacts();
        $stats = $this->buildStaffStats($orders, $variants, $contacts);

        $pendingOrders = [];
        foreach ($orders as $o) {
            if (in_array((string) ($o['status'] ?? ''), ['pending', 'preparing'], true)) {
                $pendingOrders[] = [
                    'id' => (int) $o['id'],
                    'order_code' => (string) $o['order_code'],
                    'customer_name' => (string) $o['customer_name'],
                    'customer_phone' => (string) $o['customer_phone'],
                    'status' => (string) $o['status'],
                ];
                if (count($pendingOrders) >= 8) {
                    break;
                }
            }
        }

        $lowStock = [];
        $variantStocks = [];
        foreach ($variants as $v) {
            $qty = (int) ($v['stock_qty'] ?? 0);
            $variantStocks[] = [
                'product_id' => (int) $v['product_id'],
                'option_index' => (int) $v['option_index'],
                'stock_qty' => $qty,
                'stock_status' => (string) ($v['stock_status'] ?? 'in_stock'),
            ];
            if ($qty > 0 && $qty <= 10 && count($lowStock) < 8) {
                $lowStock[] = [
                    'product_id' => (int) $v['product_id'],
                    'option_index' => (int) $v['option_index'],
                    'product_name' => (string) $v['product_name'],
                    'short_label' => (string) $v['short_label'],
                    'sku_display' => (string) $v['sku_display'],
                    'stock_qty' => $qty,
                ];
            }
        }

        return [
            'stats' => $stats,
            'pending_orders' => $pendingOrders,
            'low_stock' => $lowStock,
            'variant_stocks' => $variantStocks,
        ];
    }

    public function index(): void
    {
        $orderModel = $this->model('OrderModel');
        $productModel = $this->model('ProductModel');
        $contentModel = $this->model('ContentModel');

        $orders = $orderModel->getFilteredOrders();
        $variants = $productModel->getAllVariantsForStaff();
        $contacts = $contentModel->getAllContacts();
        $filterMeta = $productModel->getCategoryHierarchy();

        $this->view('pages/staff', [
            'pageTitle' => 'Bàn làm việc Nhân viên | BakeMate',
            'activeNav' => 'staff',
            'orders' => $orders,
            'variants' => $variants,
            'categories' => $filterMeta['categories'] ?? [],
            'contacts' => $contacts,
            'staffStats' => $this->buildStaffStats($orders, $variants, $contacts),
        ]);
    }

    public function ajaxStats(): void
    {
        Rbac::requireRolesJson(['staff', 'admin']);
        $this->requireGetJson();
        $this->jsonResponse('success', 200, $this->loadStaffSnapshot(), 'OK');
    }

    public function ajaxOrderDetail(): void
    {
        Rbac::requireRolesJson(['staff', 'admin']);
        $this->requireGetJson();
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
        $orderId = (int) ($in['order_id'] ?? 0);
        if ($orderId <= 0) {
            $this->jsonResponse('error', 422, [], 'Mã đơn hàng không hợp lệ.');
        }
        $res = $this->model('OrderModel')->updateOrderStatus(
            $orderId,
            trim((string) ($in['status'] ?? '')),
            $actor,
            trim((string) ($in['note'] ?? ''))
        );
        if (empty($res['ok'])) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $snapshot = $this->loadStaffSnapshot();
        $res['order_id'] = $orderId;
        $res['stats'] = $snapshot['stats'];
        $res['pending_orders'] = $snapshot['pending_orders'];
        if (($res['status'] ?? '') === 'cancelled') {
            $res['low_stock'] = $snapshot['low_stock'];
            $res['variant_stocks'] = $snapshot['variant_stocks'];
        }
        $this->jsonResponse('success', 200, $res, $res['message']);
    }

    public function ajaxVerifyPayment(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $orderId = (int) ($in['order_id'] ?? 0);
        if ($orderId <= 0) {
            $this->jsonResponse('error', 422, [], 'Mã đơn hàng không hợp lệ.');
        }
        $res = $this->model('OrderModel')->markOrderPaid($orderId, null, $actor);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $snapshot = $this->loadStaffSnapshot();
        $this->jsonResponse('success', 200, [
            'order_id' => $orderId,
            'payment_status' => 'paid',
            'can_manual_confirm' => false,
            'stats' => $snapshot['stats'],
        ], $res['message']);
    }

    public function ajaxStockHistory(): void
    {
        Rbac::requireRolesJson(['staff', 'admin']);
        $this->requireGetJson();
        $productId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT);
        $optionIndex = filter_var($_GET['option_index'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId <= 0 || $optionIndex === false || $optionIndex < 0 || $optionIndex > 255) {
            $this->jsonResponse('error', 422, [], 'Thông tin biến thể không hợp lệ.');
        }
        $history = $this->model('ProductModel')->getStockHistory($productId, $optionIndex);
        $this->jsonResponse('success', 200, ['history' => $history], 'OK');
    }

    public function ajaxUpdateStock(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();

        $productId = (int) ($in['product_id'] ?? 0);
        $rawOption = $in['option_index'] ?? null;
        $rawStock = $in['stock_qty'] ?? null;
        $hasExpected = array_key_exists('expected_qty', $in);
        $rawExpected = $hasExpected ? $in['expected_qty'] : null;

        $optionIndex = is_bool($rawOption) ? false : filter_var($rawOption, FILTER_VALIDATE_INT);
        $stockQty = is_bool($rawStock) ? false : filter_var($rawStock, FILTER_VALIDATE_INT);
        $expectedQty = $hasExpected
            ? (is_bool($rawExpected) ? false : filter_var($rawExpected, FILTER_VALIDATE_INT))
            : null;
        if ($productId <= 0 || $optionIndex === false || $optionIndex < 0 || $optionIndex > 255) {
            $this->jsonResponse('error', 422, [], 'Thiếu thông tin biến thể cần cập nhật tồn kho.');
        }
        if ($stockQty === false || $stockQty < 0 || $stockQty > 4294967295 || $expectedQty === false || ($expectedQty !== null && $expectedQty < 0)) {
            $this->jsonResponse('error', 422, [], 'Số lượng tồn kho mới phải là số nguyên không âm trong giới hạn cho phép.');
        }

        $note = trim((string) ($in['note'] ?? ''));
        if (mb_strlen($note, 'UTF-8') > 500) {
            $this->jsonResponse('error', 422, [], 'Ghi chú điều chỉnh tồn kho tối đa 500 ký tự.');
        }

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
        $snapshot = $this->loadStaffSnapshot();
        $res['stats'] = $snapshot['stats'];
        $res['low_stock'] = $snapshot['low_stock'];
        $this->jsonResponse('success', 200, $res, $res['message']);
    }

    private function parseStrictPositiveInt(mixed $raw): ?int
    {
        if (is_bool($raw) || $raw === null) {
            return null;
        }
        $val = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $val !== false ? (int) $val : null;
    }

    private function enforceSupportChatRateLimit(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $now = time();
        $hits = array_values(array_filter(
            (array) ($_SESSION['bakemate_staff_chat_hits'] ?? []),
            static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < 60
        ));
        if (count($hits) >= 20) {
            $this->jsonResponse('error', 429, [], 'Bạn gửi tin nhắn quá nhanh. Vui lòng chờ vài giây rồi thử lại.');
        }
        $hits[] = $now;
        $_SESSION['bakemate_staff_chat_hits'] = $hits;
    }

    public function ajaxContactThread(): void
    {
        Rbac::requireRolesJson(['staff', 'admin']);
        $this->requireGetJson();
        $contactId = $this->parseStrictPositiveInt($_GET['contact_id'] ?? null);
        if ($contactId === null) {
            $this->jsonResponse('error', 422, [], 'Mã yêu cầu hỗ trợ không hợp lệ.');
        }
        $afterId = filter_var($_GET['after_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $afterId = $afterId !== false ? (int) $afterId : 0;

        $thread = $this->model('ContentModel')->getContactThreadForStaff($contactId, $afterId, 100);
        if ($thread === null) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy yêu cầu hỗ trợ.');
        }
        $this->jsonResponse('success', 200, $thread, 'OK');
    }

    public function ajaxSendContactMessage(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $contactId = $this->parseStrictPositiveInt($in['contact_id'] ?? null);
        if ($contactId === null) {
            $this->jsonResponse('error', 422, [], 'Mã yêu cầu hỗ trợ không hợp lệ.');
        }
        $message = trim((string) ($in['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > 2000) {
            $this->jsonResponse('error', 422, [], 'Nội dung tin nhắn phải từ 1 đến 2.000 ký tự.');
        }
        $this->enforceSupportChatRateLimit();

        $res = $this->model('ContentModel')->addContactMessage($contactId, $actor, $message, false);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 422), [], (string) $res['message']);
        }
        $snapshot = $this->loadStaffSnapshot();
        $this->jsonResponse('success', 200, [
            'message_item' => $res['message_item'],
            'contact' => $res['contact'],
            'stats' => $snapshot['stats'],
        ], 'Đã gửi tin nhắn hỗ trợ đến khách hàng.');
    }

    public function ajaxReplyContact(): void
    {
        $actor = Rbac::requireRolesJson(['staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $contactId = $this->parseStrictPositiveInt($in['contact_id'] ?? null);
        $status = trim((string) ($in['status'] ?? 'resolved'));
        $reply = trim((string) ($in['reply'] ?? ''));
        if ($contactId === null) {
            $this->jsonResponse('error', 422, [], 'Mã yêu cầu hỗ trợ không hợp lệ.');
        }
        if (!in_array($status, ['new', 'in_progress', 'resolved'], true)) {
            $this->jsonResponse('error', 422, [], 'Trạng thái xử lý liên hệ không hợp lệ.');
        }
        if (mb_strlen($reply, 'UTF-8') > 2000) {
            $this->jsonResponse('error', 422, [], 'Ghi chú nội bộ tối đa 2.000 ký tự.');
        }

        $contentModel = $this->model('ContentModel');
        $ok = $contentModel->updateContact(
            $contactId,
            $status,
            $reply,
            (int) $actor['id']
        );
        if (!$ok) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy yêu cầu hỗ trợ cần cập nhật.');
        }
        $contact = $contentModel->getContactById($contactId);
        $snapshot = $this->loadStaffSnapshot();
        $this->jsonResponse('success', 200, [
            'contact' => $contact,
            'stats' => $snapshot['stats'],
        ], 'Đã lưu trạng thái xử lý và ghi chú nội bộ.');
    }
}
