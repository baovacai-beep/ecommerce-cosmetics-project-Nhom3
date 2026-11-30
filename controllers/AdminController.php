<?php
declare(strict_types=1);

/**
 * ============================================================================
 * BAKEMATE E-COMMERCE SYSTEM - ADMIN CONTROLLER
 * Project: BakeMate (bakemate-ecommerce-project)
 * Module: Feature Admin Dashboard 8 Tabs (feature/admin-dashboard)
 * Author: Tran Thi Bao Ngoc (Bao Ngoc - Admin / PM / Data Lead)
 * Description:
 *   Trung tâm điều khiển Quản trị viên 8 Tab nghiệp vụ:
 *   1. Quản lý Đơn hàng & Duyệt yêu cầu hủy đơn hoàn kho (F17, F23)
 *   2. Quản lý Sản phẩm, Phân loại, Giá bán & Tồn kho (F14, F16)
 *   3. Quản lý Công thức làm bánh & Định lượng (F15)
 *   4. Quản lý Voucher khuyến mãi & Giảm giá (F22)
 *   5. Quản trị Bài viết & Blog CMS
 *   6. Kiểm duyệt Đánh giá sản phẩm (F21)
 *   7. Quản lý Người dùng, Phân quyền Super Admin & Security Logs (NFR04, NFR05)
 *   8. Xử lý Tin nhắn Phản hồi & Liên hệ Khách hàng
 * Security: RBAC (Role-Based Access Control) cho Admin / Super Admin, JSON CSRF
 * ============================================================================
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class AdminController extends Controller
{
    public function index(): void
    {
        $orderModel = $this->model('OrderModel');
        $productModel = $this->model('ProductModel');
        $recipeModel = $this->model('RecipeModel');
        $userModel = $this->model('UserModel');
        $contentModel = $this->model('ContentModel');

        $cancelRequests = $this->getCancelRequests($orderModel);
        $chatbotService = new ChatbotService();
        $cbCfg = $chatbotService->getEffectiveConfig($contentModel);

        $this->view('pages/admin', [
            'pageTitle' => 'Trung tâm Quản trị (Admin) | BakeMate',
            'activeNav' => 'admin',
            'stats' => $contentModel->getDashboardStats(),
            'orders' => $orderModel->getAllOrders(),
            'cancelRequests' => $cancelRequests,
            'products' => $productModel->getCatalog([], true),
            'recipes' => $recipeModel->getAllRecipes([], true),
            'coupons' => $contentModel->getAllCoupons(),
            'blogPosts' => $contentModel->getBlogPosts('all', '', true),
            'reviews' => $contentModel->getAllReviews(),
            'users' => $userModel->getAllUsers(),
            'securityLogs' => $userModel->getSecurityLogs(25),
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

    private function getCancelRequests(object $orderModel): array
    {
        $orders = $orderModel->getAllOrders();
        $out = [];
        foreach ($orders as $o) {
            if (!empty($o['cancel_request'])) {
                $req = $o['cancel_request'];
                $req['order_code'] = $o['order_code'];
                $req['customer_name'] = $o['customer_name'];
                $req['order_status'] = $o['status'];
                $out[] = $req;
            }
        }
        return $out;
    }

    public function ajaxSaveProduct(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();

        $imagePath = trim((string) ($_POST['image_path'] ?? ''));
        if (!empty($_FILES['product_image']['name'])) {
            $up = UploadService::storeImage($_FILES['product_image'], 'products');
            if (!$up['ok']) {
                $this->jsonResponse('error', 422, [], $up['error']);
            }
            $imagePath = $up['path'];
        }

        try {
            $res = $this->model('ProductModel')->saveAdminProduct([
                'id' => (int) ($_POST['id'] ?? 0),
                'name' => (string) ($_POST['name'] ?? ''),
                'category_name' => (string) ($_POST['category_name'] ?? 'Nguyên liệu'),
                'brand_name' => (string) ($_POST['brand_name'] ?? 'BakeMate'),
                'packaging_label' => (string) ($_POST['packaging_label'] ?? 'Tiêu chuẩn'),
                'price' => (int) ($_POST['price'] ?? 0),
                'old_price' => (int) ($_POST['old_price'] ?? 0),
                'stock_qty' => (int) ($_POST['stock_qty'] ?? 0),
                'stock_status' => (string) ($_POST['stock_status'] ?? 'in_stock'),
                'description' => (string) ($_POST['description'] ?? ''),
                'is_perishable' => !empty($_POST['is_perishable']),
                'is_new' => !empty($_POST['is_new']),
                'is_featured' => !empty($_POST['is_featured']),
                'image_path' => $imagePath,
            ]);
            $this->jsonResponse('success', 200, $res, $res['message']);
        } catch (InvalidArgumentException $e) {
            $this->jsonResponse('error', 422, [], $e->getMessage());
        }
    }

    public function ajaxToggleProductVisibility(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('ProductModel')->toggleVisibility((int) ($in['product_id'] ?? 0));
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 404, $res, $res['message']);
    }

    public function ajaxSaveRecipe(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        try {
            $res = $this->model('RecipeModel')->saveAdminRecipe($in);
            $this->jsonResponse('success', 200, $res, $res['message']);
        } catch (InvalidArgumentException $e) {
            $this->jsonResponse('error', 422, [], $e->getMessage());
        }
    }

    public function ajaxDeleteRecipe(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $ok = $this->model('RecipeModel')->deleteRecipe((int) ($in['recipe_id'] ?? 0));
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 400, [], $ok ? 'Đã xóa công thức.' : 'Không thể xóa công thức.');
    }

    public function ajaxSaveCoupon(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('ContentModel')->saveCoupon($in);
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 422, [], $res['message']);
    }

    public function ajaxToggleCoupon(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $ok = $this->model('ContentModel')->toggleCoupon((int) ($in['coupon_id'] ?? 0));
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 400, [], 'Đã đổi trạng thái mã ưu đãi.');
    }

    public function ajaxSaveBlogPost(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('ContentModel')->saveBlogPost($in);
        $this->jsonResponse('success', 200, $res, $res['message']);
    }

    public function ajaxModerateReview(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $ok = $this->model('ContentModel')->setReviewStatus((int) ($in['review_id'] ?? 0), trim((string) ($in['status'] ?? 'approved')));
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 400, [], 'Đã cập nhật hiển thị đánh giá.');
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
        if (empty($actor['is_super_admin'])) {
            $this->jsonResponse('error', 403, [], 'Chỉ Super Admin mới có quyền cấp tài khoản Quản trị / Nhân viên.');
        }
        $in = $this->jsonInput();
        $fullName = trim((string) ($in['full_name'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $phone = trim((string) ($in['phone'] ?? ''));
        $password = (string) ($in['password'] ?? '');
        $role = trim((string) ($in['role'] ?? 'staff'));

        if (mb_strlen($fullName, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập họ tên, email hợp lệ và mật khẩu tối thiểu 8 ký tự.');
        }

        $res = $this->model('UserModel')->createPrivilegedAccount($fullName, $email, $phone, $password, $role);
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 409, [], $res['message']);
    }

    public function ajaxHandleCancelRequest(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('OrderModel')->handleCancelRequest(
            (int) ($in['request_id'] ?? 0),
            trim((string) ($in['decision'] ?? 'reject')),
            trim((string) ($in['admin_note'] ?? ''))
        );
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 400, [], $res['message']);
    }

    public function ajaxUpdateOrderStatus(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $res = $this->model('OrderModel')->updateOrderStatus((int) ($in['order_id'] ?? 0), trim((string) ($in['status'] ?? '')));
        $this->jsonResponse($res['ok'] ? 'success' : 'error', $res['ok'] ? 200 : 422, $res, $res['message']);
    }

    public function ajaxReplyContact(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $ok = $this->model('ContentModel')->updateContact((int) ($in['contact_id'] ?? 0), trim((string) ($in['status'] ?? 'resolved')), trim((string) ($in['reply'] ?? '')));
        $this->jsonResponse($ok ? 'success' : 'error', $ok ? 200 : 400, [], 'Đã lưu trạng thái liên hệ.');
    }

    public function ajaxSaveChatbotSettings(): void
    {
        Rbac::requireRolesJson(['admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $contentModel = $this->model('ContentModel');
        $contentModel->saveChatbotSettings($in);
        unset($_SESSION['chat_previous_id'], $_SESSION['chat_history']);
        $effective = (new ChatbotService())->getEffectiveConfig($contentModel);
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
            'mode' => (string) ($res['mode'] ?? 'local_catalog'),
            'provider_used' => (string) ($res['provider_used'] ?? 'local'),
            'model_used' => (string) ($res['model_used'] ?? ''),
            'fallback_reason' => (string) ($res['fallback_reason'] ?? ''),
            'latency_ms' => (int) ($res['latency_ms'] ?? 0),
        ], 'Đã kiểm tra phản hồi AI.');
    }
}
