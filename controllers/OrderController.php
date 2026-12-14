<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class OrderController extends Controller
{
    public function cart(): void
    {
        $orderModel = $this->model('OrderModel');
        $contentModel = $this->model('ContentModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;
        $summary = $orderModel->getCartSummary($uid, false);
        $crossSellProducts = $orderModel->getCartCrossSellProducts($uid, 4);
        $wishlistIds = $contentModel->getWishlistIds($uid);

        $this->view('pages/cart', [
            'pageTitle' => 'Giỏ hàng | BakeMate',
            'activeNav' => 'cart',
            'summary' => $summary,
            'crossSellProducts' => $crossSellProducts,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function checkout(): void
    {
        $orderModel = $this->model('OrderModel');
        $userModel = $this->model('UserModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $summary = $orderModel->getCartSummary($uid, true);
        $addresses = $uid
            ? $userModel->getAddresses($uid)
            : $this->normalizeGuestAddresses((array) ($_SESSION['bakemate_guest_addresses'] ?? []));
        if (!$uid) {
            $_SESSION['bakemate_guest_addresses'] = $addresses;
        }

        $this->view('pages/checkout', [
            'pageTitle' => 'Thanh toán đơn hàng | BakeMate',
            'activeNav' => 'cart',
            'summary' => $summary,
            'addresses' => $addresses,
            'addressesJson' => json_encode(array_values($addresses), JSON_UNESCAPED_UNICODE),
            'isLoggedIn' => $uid !== null,
            'vietQrReady' => VietQrBankService::isReady(),
            'vnpayIsLive' => VnPayService::paymentReturnUrl($user) !== null,
            'vnpayIsSandbox' => VnPayService::isSandboxMode($orderModel->getConnection()),
            'vnpayReady' => VnPayService::isCheckoutReady($orderModel->getConnection(), $user),
            'bankVerifyIsLive' => SePayService::isConfigured() || (trim((string) (CassoService::getConfig()['api_key'] ?? '')) !== ''),
            'isLocalDemoMode' => App::isLocalDemoMode($orderModel->getConnection()),
            'locationsJson' => json_encode(ShippingService::VN_LOCATIONS, JSON_UNESCAPED_UNICODE),
            'shippingZonesJson' => json_encode(ShippingService::SHIPPING_ZONES, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function buildAbsoluteUrl(string $path): ?string
    {
        return App::absoluteUrl($path);
    }

    private function resolveClientIp(): string
    {
        $raw = App::isTrustedProxyRequest()
            ? trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'))
            : trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        if (str_contains($raw, ',')) {
            $raw = trim(explode(',', $raw)[0]);
        }
        return filter_var($raw, FILTER_VALIDATE_IP) ? $raw : '127.0.0.1';
    }

    public function orderSuccess(): void
    {
        $orderModel = $this->model('OrderModel');
        $code = trim((string) ($_GET['code'] ?? $_SESSION['bakemate_last_order_code'] ?? ''));
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;
        $order = $code !== '' ? $orderModel->getOrderByCodeForViewer($code, $uid) : null;
        $vietQr = ($order && $order['payment_method'] === 'vietqr'
            && $order['status'] !== 'cancelled' && $order['payment_status'] === 'pending_verify'
            && VietQrBankService::isReady())
            ? VietQrBankService::buildPaymentPayload((string) $order['order_code'], (int) $order['total_amount'])
            : null;

        $vnpayRetryUrl = '';
        $vnpayRetryEligible = $order && VnPayService::canRetryOrder($order);
        $orderIsVnpaySandbox = $order && VnPayService::isSandboxOrder($order);
        if ($vnpayRetryEligible) {
            if (VnPayService::isLocalSandboxOrder($order)) {
                if (VnPayService::isLocalSandboxAllowed($orderModel->getConnection())
                    && (!is_array($user) || strtolower((string) ($user['role'] ?? '')) !== 'staff')) {
                    $vnpayRetryUrl = App::url('?c=order&a=vnpaySandbox&code=' . urlencode((string) $order['order_code']));
                }
            } elseif (VnPayService::isRemoteSandboxOrder($order)) {
                $returnUrl = VnPayService::isSandboxUrl() ? VnPayService::paymentReturnUrl($user) : null;
                if ($returnUrl !== null) {
                    $vnpayRetryUrl = VnPayService::buildPaymentUrl(
                        (string) $order['order_code'],
                        (int) $order['total_amount'],
                        $returnUrl,
                        $this->resolveClientIp()
                    );
                }
            } else {
                $returnUrl = !VnPayService::isSandboxUrl() ? VnPayService::paymentReturnUrl($user) : null;
                if ($returnUrl !== null) {
                    $vnpayRetryUrl = VnPayService::buildPaymentUrl(
                        (string) $order['order_code'],
                        (int) $order['total_amount'],
                        $returnUrl,
                        $this->resolveClientIp()
                    );
                }
            }
        }

        $this->view('pages/order-success', [
            'pageTitle' => ($order ? 'Đặt hàng thành công #' . $order['order_code'] : 'Hóa đơn đơn hàng') . ' | BakeMate',
            'activeNav' => 'orders',
            'order' => $order,
            'vietQr' => $vietQr,
            'vnpayRetryUrl' => $vnpayRetryUrl,
            'vnpayRetryEligible' => $vnpayRetryEligible,
            'vnpayNotice' => trim((string) ($_GET['vnpay_msg'] ?? '')),
            'vnpayStatus' => trim((string) ($_GET['vnpay'] ?? '')),
            'vnpayIsLive' => VnPayService::paymentReturnUrl($user) !== null,
            'vnpayIsSandbox' => $orderIsVnpaySandbox || VnPayService::isSandboxMode($orderModel->getConnection()),
            'orderIsVnpaySandbox' => $orderIsVnpaySandbox,
            'bankVerifyIsLive' => SePayService::isConfigured() || (trim((string) (CassoService::getConfig()['api_key'] ?? '')) !== ''),
            'isLocalDemoMode' => App::isLocalDemoMode($orderModel->getConnection()),
            'cassoPollSec' => CassoService::getConfig()['poll_cache_ttl_sec'] + 1,
        ]);
    }

    public function orders(): void
    {
        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $q = trim((string) ($_GET['q'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? 'all'));
        $orders = $orderModel->getOrdersForViewer($uid, $q, $status);

        $this->view('pages/orders', [
            'pageTitle' => 'Theo dõi & Lịch sử đơn hàng | BakeMate',
            'activeNav' => 'orders',
            'orders' => $orders,
            'searchQuery' => $q,
            'statusFilter' => $status,
        ]);
    }

    public function ajaxCartAdd(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $pid = (int) ($in['product_id'] ?? 0);
        $opt = (int) ($in['option_index'] ?? 0);
        $qty = max(1, (int) ($in['quantity'] ?? 1));
        $group = trim((string) ($in['recipe_group_id'] ?? ''));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $res = $orderModel->addItemToCart($uid, $pid, $opt, $qty, $group);
        if (!$res['ok']) {
            $this->jsonResponse('error', 409, [], $res['message']);
        }
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['cart_count' => $summary['total_count'], 'summary' => $summary], $res['message']);
    }

    public function ajaxCartUpdate(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $pid = (int) ($in['product_id'] ?? 0);
        $opt = (int) ($in['option_index'] ?? 0);
        $qty = (int) ($in['quantity'] ?? 1);
        $group = trim((string) ($in['recipe_group_id'] ?? ''));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $res = $orderModel->updateQuantity($uid, $pid, $opt, $group, $qty);
        if (!$res['ok']) {
            $this->jsonResponse('error', 409, [], $res['message']);
        }
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => $summary['total_count']], $res['message']);
    }

    public function ajaxCartRemove(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $pid = (int) ($in['product_id'] ?? 0);
        $opt = (int) ($in['option_index'] ?? 0);
        $group = trim((string) ($in['recipe_group_id'] ?? ''));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $res = $orderModel->removeItem($uid, $pid, $opt, $group);
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => $summary['total_count']], $res['message']);
    }

    public function ajaxCartRemoveCombo(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $group = trim((string) ($in['recipe_group_id'] ?? ''));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $res = $orderModel->removeComboGroup($uid, $group);
        if (!$res['ok']) {
            $this->jsonResponse('error', 400, [], $res['message']);
        }
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => $summary['total_count']], $res['message']);
    }

    public function ajaxCartSelect(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $targets = $in['targets'] ?? ['ALL'];
        $selected = !empty($in['selected']);

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $orderModel->setSelection($uid, is_array($targets) ? $targets : ['ALL'], $selected);
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => $summary['total_count']], 'Đã cập nhật lựa chọn.');
    }

    public function ajaxCartSelectGroup(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $group = trim((string) ($in['recipe_group_id'] ?? ''));
        $selected = !empty($in['selected']);

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $orderModel->setGroupSelection($uid, $group, $selected);
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => $summary['total_count']], 'Đã cập nhật lựa chọn nhóm sản phẩm.');
    }

    public function ajaxCartRemoveSelected(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $res = $orderModel->removeSelectedItems($uid);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', 400, [], (string) $res['message']);
        }
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => $summary['total_count']], (string) $res['message']);
    }

    public function ajaxCartClear(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $res = $orderModel->clearCart($uid);
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary, 'cart_count' => 0], (string) $res['message']);
    }

    public function ajaxApplyCoupon(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();
        $code = trim((string) ($in['code'] ?? ''));
        $email = trim((string) ($in['customer_email'] ?? ''));
        $phone = trim((string) ($in['customer_phone'] ?? ''));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;
        if ($email === '' && $user && !empty($user['email'])) {
            $email = (string) $user['email'];
        }
        if ($phone === '' && $user && !empty($user['phone'])) {
            $phone = (string) $user['phone'];
        }

        $summary = $orderModel->getCartSummary($uid, true);
        $res = $orderModel->applyCouponCode($code, (int) $summary['selected_subtotal'], $uid, $email, $phone);
        if (!$res['ok']) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $nextSummary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $nextSummary], $res['message']);
    }

    public function ajaxRemoveCoupon(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();
        $scope = trim((string) ($in['scope'] ?? 'all'));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $orderModel->removeCoupon($scope);
        $summary = $orderModel->getCartSummary($uid);
        $this->jsonResponse('success', 200, ['summary' => $summary], 'Đã gỡ mã ưu đãi.');
    }

    public function ajaxShippingPreview(): void
    {
        Rbac::requireRolesJson(['customer', 'admin']);
        $province = trim((string) ($_GET['province'] ?? 'TP. Hồ Chí Minh'));
        $district = trim((string) ($_GET['district'] ?? 'Quận 3'));
        $method = trim((string) ($_GET['shipping_method'] ?? 'fast'));

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $cur = $orderModel->getCartSummary($uid, true);
        $zone = ShippingService::resolveZone($province, $district);
        $avail = ShippingService::getAvailableMethods($zone, (bool) $cur['has_perishable']);
        $effectiveMethod = $method;
        if (empty($avail['blocked']) && !empty($avail['methods'])) {
            $validIds = array_column($avail['methods'], 'id');
            if (!in_array($effectiveMethod, $validIds, true)) {
                $effectiveMethod = (string) $avail['methods'][0]['id'];
            }
        }
        $feeInfo = ShippingService::calculateShippingFee($zone, $effectiveMethod, (bool) $cur['has_perishable']);
        $updated = $orderModel->getCartSummary($uid, false, $feeInfo['valid'] ? (int) $feeInfo['fee'] : 0);

        $this->jsonResponse('success', 200, [
            'zone' => $zone,
            'zone_label' => (string) (ShippingService::SHIPPING_ZONES[$zone]['label'] ?? ''),
            'blocked' => $avail['blocked'] || !$feeInfo['valid'],
            'reason' => $feeInfo['valid'] ? $avail['reason'] : $feeInfo['reason'],
            'methods' => $avail['methods'],
            'selected_method' => $feeInfo['method_id'],
            'shipping_fee' => (int) $feeInfo['fee'],
            'summary' => $updated,
        ], 'OK');
    }

    private function parseStrictAddressId(mixed $raw): ?int
    {
        if (is_bool($raw) || $raw === null) {
            return null;
        }
        $val = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $val !== false ? (int) $val : null;
    }

    private function normalizeAddressPhone(string $raw): string
    {
        $clean = preg_replace('/[\s.-]/', '', trim($raw)) ?? '';
        if (str_starts_with($clean, '+84')) {
            $clean = '0' . substr($clean, 3);
        } elseif (str_starts_with($clean, '84') && strlen($clean) === 11) {
            $clean = '0' . substr($clean, 2);
        }
        return $clean;
    }

    private function validateAddressPayload(array $in, bool $defaultIfMissing = true): array
    {
        $name = trim((string) ($in['recipient_name'] ?? ''));
        $phone = $this->normalizeAddressPhone((string) ($in['phone'] ?? ''));
        $province = trim((string) ($in['province'] ?? ''));
        $district = trim((string) ($in['district'] ?? ''));
        $ward = trim((string) ($in['ward'] ?? ''));
        $street = trim((string) ($in['street_address'] ?? ''));

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120) {
            $this->jsonResponse('error', 422, [], 'Họ và tên người nhận phải từ 2 đến 120 ký tự.');
        }
        if (!preg_match('/^(0[35789])[0-9]{8}$/', $phone)) {
            $this->jsonResponse('error', 422, [], 'Số điện thoại nhận hàng phải gồm 10 chữ số hợp lệ tại Việt Nam.');
        }
        if (
            $province === '' || mb_strlen($province, 'UTF-8') > 100
            || $district === '' || mb_strlen($district, 'UTF-8') > 100
            || $ward === '' || mb_strlen($ward, 'UTF-8') > 100
        ) {
            $this->jsonResponse('error', 422, [], 'Vui lòng chọn đầy đủ Tỉnh/Thành phố, Quận/Huyện và Phường/Xã.');
        }
        if (mb_strlen($street, 'UTF-8') < 4 || mb_strlen($street, 'UTF-8') > 255) {
            $this->jsonResponse('error', 422, [], 'Số nhà, tên đường cụ thể phải từ 4 đến 255 ký tự.');
        }

        $isDefault = array_key_exists('is_default', $in)
            ? Model::parseBoolFlag($in['is_default'], false)
            : $defaultIfMissing;

        return [
            'recipient_name' => $name,
            'phone' => $phone,
            'province' => $province,
            'district' => $district,
            'ward' => $ward,
            'street_address' => $street,
            'is_default' => $isDefault ? 1 : 0,
        ];
    }

    private function normalizeGuestAddresses(array $rawList): array
    {
        $list = [];
        $seen = [];
        foreach ($rawList as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = $this->parseStrictAddressId($item['id'] ?? null);
            if ($id === null || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $item['id'] = $id;
            $item['is_default'] = !empty($item['is_default']) ? 1 : 0;
            $list[] = $item;
        }
        if (!empty($list)) {
            $hasDefault = false;
            foreach ($list as $it) {
                if (!empty($it['is_default'])) {
                    $hasDefault = true;
                    break;
                }
            }
            if (!$hasDefault) {
                $list[0]['is_default'] = 1;
            }
            usort($list, static function (array $a, array $b): int {
                $defCmp = ((int) ($b['is_default'] ?? 0)) <=> ((int) ($a['is_default'] ?? 0));
                if ($defCmp !== 0) {
                    return $defCmp;
                }
                return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
            });
        }
        return array_values($list);
    }

    private function nextGuestAddressId(array $list): int
    {
        $maxId = (int) ($_SESSION['bakemate_guest_addr_seq'] ?? 0);
        foreach ($list as $it) {
            $id = (int) ($it['id'] ?? 0);
            if ($id > $maxId) {
                $maxId = $id;
            }
        }
        $next = $maxId + 1;
        $_SESSION['bakemate_guest_addr_seq'] = $next;
        return $next;
    }

    public function ajaxSaveAddress(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $in = $this->jsonInput();
        $validated = $this->validateAddressPayload($in, true);

        $user = Rbac::currentUser();
        if ($user) {
            $userModel = $this->model('UserModel');
            $uid = (int) $user['id'];
            $addr = $userModel->saveAddress($uid, $validated);
            $addresses = $userModel->getAddresses($uid);
        } else {
            $list = $this->normalizeGuestAddresses((array) ($_SESSION['bakemate_guest_addresses'] ?? []));
            if (count($list) >= 10) {
                $this->jsonResponse('error', 422, [], 'Phiên khách vãng lai chỉ lưu tối đa 10 địa chỉ tạm thời. Hãy xóa bớt hoặc đăng nhập để lưu lâu dài.');
            }
            $wantDefault = !empty($validated['is_default']) || empty($list);
            if ($wantDefault) {
                foreach ($list as &$old) {
                    $old['is_default'] = 0;
                }
                unset($old);
            }
            $addr = [
                'id' => $this->nextGuestAddressId($list),
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'province' => $validated['province'],
                'district' => $validated['district'],
                'ward' => $validated['ward'],
                'street_address' => $validated['street_address'],
                'zone_type' => ShippingService::resolveZone($validated['province'], $validated['district']),
                'is_default' => $wantDefault ? 1 : 0,
            ];
            array_unshift($list, $addr);
            $addresses = $this->normalizeGuestAddresses($list);
            $_SESSION['bakemate_guest_addresses'] = $addresses;
        }

        $this->jsonResponse('success', 200, [
            'address' => $addr,
            'addresses' => $addresses,
        ], 'Đã lưu địa chỉ nhận hàng.');
    }

    public function ajaxUpdateAddress(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $in = $this->jsonInput();
        $addrId = $this->parseStrictAddressId($in['address_id'] ?? $in['id'] ?? null);
        if ($addrId === null) {
            $this->jsonResponse('error', 422, [], 'Mã địa chỉ phải là số nguyên dương hợp lệ.');
        }
        $validated = $this->validateAddressPayload($in, false);

        $user = Rbac::currentUser();
        if ($user) {
            $userModel = $this->model('UserModel');
            $uid = (int) $user['id'];
            $updated = $userModel->updateAddress($uid, $addrId, $validated);
            if ($updated === null) {
                $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ thuộc tài khoản của bạn.');
            }
            $addresses = $userModel->getAddresses($uid);
        } else {
            $list = $this->normalizeGuestAddresses((array) ($_SESSION['bakemate_guest_addresses'] ?? []));
            $targetIdx = null;
            $hasOtherDefault = false;
            foreach ($list as $idx => $item) {
                if ((int) ($item['id'] ?? 0) === $addrId) {
                    $targetIdx = $idx;
                } elseif (!empty($item['is_default'])) {
                    $hasOtherDefault = true;
                }
            }
            if ($targetIdx === null) {
                $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ trong phiên hiện tại.');
            }
            $wasDefault = !empty($list[$targetIdx]['is_default']);
            $isDefault = (!empty($validated['is_default']) || ($wasDefault && !$hasOtherDefault) || !$hasOtherDefault) ? 1 : 0;
            if ($isDefault === 1) {
                foreach ($list as &$old) {
                    $old['is_default'] = 0;
                }
                unset($old);
            }
            $updated = [
                'id' => $addrId,
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'province' => $validated['province'],
                'district' => $validated['district'],
                'ward' => $validated['ward'],
                'street_address' => $validated['street_address'],
                'zone_type' => ShippingService::resolveZone($validated['province'], $validated['district']),
                'is_default' => $isDefault,
            ];
            $list[$targetIdx] = $updated;
            $addresses = $this->normalizeGuestAddresses($list);
            $_SESSION['bakemate_guest_addresses'] = $addresses;
        }

        $this->jsonResponse('success', 200, [
            'address' => $updated,
            'addresses' => $addresses,
        ], 'Đã cập nhật địa chỉ nhận hàng thành công.');
    }

    public function ajaxSetDefaultAddress(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $in = $this->jsonInput();
        $addrId = $this->parseStrictAddressId($in['address_id'] ?? null);
        if ($addrId === null) {
            $this->jsonResponse('error', 422, [], 'Mã địa chỉ phải là số nguyên dương hợp lệ.');
        }

        $user = Rbac::currentUser();
        if ($user) {
            $userModel = $this->model('UserModel');
            $uid = (int) $user['id'];
            if (!$userModel->setDefaultAddress($uid, $addrId)) {
                $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ thuộc tài khoản của bạn.');
            }
            $addresses = $userModel->getAddresses($uid);
        } else {
            $list = $this->normalizeGuestAddresses((array) ($_SESSION['bakemate_guest_addresses'] ?? []));
            $found = false;
            foreach ($list as &$item) {
                if ((int) ($item['id'] ?? 0) === $addrId) {
                    $item['is_default'] = 1;
                    $found = true;
                } else {
                    $item['is_default'] = 0;
                }
            }
            unset($item);
            if (!$found) {
                $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ trong phiên hiện tại.');
            }
            $addresses = $this->normalizeGuestAddresses($list);
            $_SESSION['bakemate_guest_addresses'] = $addresses;
        }

        $this->jsonResponse('success', 200, ['addresses' => $addresses], 'Đã đặt làm địa chỉ giao hàng mặc định.');
    }

    public function ajaxDeleteAddress(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $in = $this->jsonInput();
        $addrId = $this->parseStrictAddressId($in['address_id'] ?? null);
        if ($addrId === null) {
            $this->jsonResponse('error', 422, [], 'Mã địa chỉ phải là số nguyên dương hợp lệ.');
        }

        $user = Rbac::currentUser();
        if ($user) {
            $userModel = $this->model('UserModel');
            $uid = (int) $user['id'];
            if (!$userModel->deleteAddress($uid, $addrId)) {
                $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ cần xóa.');
            }
            $addresses = $userModel->getAddresses($uid);
        } else {
            $list = $this->normalizeGuestAddresses((array) ($_SESSION['bakemate_guest_addresses'] ?? []));
            $before = count($list);
            $list = array_values(array_filter($list, static fn(array $it): bool => (int) ($it['id'] ?? 0) !== $addrId));
            if (count($list) === $before) {
                $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ cần xóa trong phiên hiện tại.');
            }
            $addresses = $this->normalizeGuestAddresses($list);
            $_SESSION['bakemate_guest_addresses'] = $addresses;
        }

        $this->jsonResponse('success', 200, ['addresses' => $addresses], 'Đã xóa địa chỉ khỏi sổ địa chỉ.');
    }

    public function ajaxPlaceOrder(): void
    {
        $this->requirePostJson();
        $user = Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();

        $reqPayMethod = trim((string) ($in['payment_method'] ?? 'cod'));
        $reqProvider = strtoupper(trim((string) ($in['ewallet_provider'] ?? 'VNPAY')));
        if (!in_array($reqPayMethod, ['cod', 'vietqr', 'ewallet'], true)
            || ($reqPayMethod === 'ewallet' && $reqProvider !== 'VNPAY')) {
            $this->jsonResponse('error', 422, [], 'Phương thức thanh toán không hợp lệ.');
        }

        $orderModel = $this->model('OrderModel');
        if ($reqPayMethod === 'vietqr' && !VietQrBankService::isReady()) {
            $this->jsonResponse('error', 503, [], 'Chuyển khoản VietQR tạm chưa khả dụng. Vui lòng chọn thanh toán khi nhận hàng.');
        }
        if ($reqPayMethod === 'ewallet' && !VnPayService::isCheckoutReady($orderModel->getConnection(), $user)) {
            $this->jsonResponse('error', 503, [], 'Cổng VNPay tạm chưa khả dụng. Vui lòng chọn thanh toán khi nhận hàng.');
        }
        $res = $orderModel->placeOrder($in, (int) $user['id']);

        if (!$res['ok']) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 400), [], $res['message']);
        }

        $orderCode = (string) $res['order_code'];
        $redirectUrl = App::url('?c=order&a=orderSuccess&code=' . urlencode($orderCode));
        $payment = is_array($res['payment'] ?? null) ? $res['payment'] : [];
        $payPayload = is_array($payment['payload'] ?? null) ? $payment['payload'] : $payment;

        $payProviderUpper = strtoupper(trim((string) ($payPayload['provider'] ?? '')));
        if (
            ($payment['payment_status'] ?? '') === 'pending_verify'
            && ($payPayload['method'] ?? '') === 'ewallet'
            && in_array($payProviderUpper, [VnPayService::PROVIDER_LIVE, VnPayService::PROVIDER_SANDBOX, VnPayService::PROVIDER_LOCAL_SANDBOX], true)
        ) {
            if ($payProviderUpper === VnPayService::PROVIDER_LOCAL_SANDBOX && VnPayService::isLocalSandboxAllowed($orderModel->getConnection())) {
                $redirectUrl = App::url('?c=order&a=vnpaySandbox&code=' . urlencode($orderCode));
            } else {
                $returnUrl = VnPayService::paymentReturnUrl($user);
                if ($returnUrl !== null) {
                    $vnpUrl = VnPayService::buildPaymentUrl(
                        $orderCode,
                        (int) ($payPayload['amount'] ?? 0),
                        $returnUrl,
                        $this->resolveClientIp()
                    );
                    if ($vnpUrl !== '') {
                        $redirectUrl = $vnpUrl;
                    }
                }
            }
        }

        $this->jsonResponse('success', 200, [
            'order_code' => $orderCode,
            'redirect_url' => $redirectUrl,
            'payment' => $payment,
        ], $res['message']);
    }

    public function ajaxVerifyVietQr(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();
        $orderCode = trim((string) ($in['order_code'] ?? ''));
        if ($orderCode === '' || strlen($orderCode) > 64 || preg_match('/^[A-Za-z0-9-]+$/', $orderCode) !== 1) {
            $this->jsonResponse('error', 422, [], 'Mã đơn hàng đối soát không hợp lệ.');
        }
        $manual = !empty($in['manual']);
        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;
        $order = $orderModel->getOrderByCodeForViewer($orderCode, $uid);
        if (!$order) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy đơn hàng hoặc bạn không có quyền truy cập.');
        }

        if (($order['payment_method'] ?? '') !== 'vietqr') {
            $this->jsonResponse('error', 422, ['payment_status' => $order['payment_status']], 'Đơn hàng này không sử dụng phương thức chuyển khoản VietQR.');
        }

        if (($order['status'] ?? '') === 'cancelled') {
            $this->jsonResponse('error', 409, ['payment_status' => $order['payment_status']], 'Đơn hàng đã bị hủy và không thể đối soát thanh toán.');
        }

        if ($order['payment_status'] === 'paid') {
            $this->jsonResponse('success', 200, [
                'payment_status' => 'paid',
                'mode' => 'already_paid',
            ], 'Đơn hàng đã được xác nhận thanh toán thành công.');
        }

        $verifyOptions = [
            'manual' => $manual,
            'created_at' => (string) ($order['created_at'] ?? ''),
            'used_tids' => $orderModel->getUsedExternalTransactionIds(),
            'pdo' => $orderModel->getConnection(),
        ];

        $res = SePayService::isConfigured()
            ? SePayService::verifyTransfer((string) $order['order_code'], (int) $order['total_amount'], $verifyOptions)
            : CassoService::verifyTransfer((string) $order['order_code'], (int) $order['total_amount'], $verifyOptions);

        if (!empty($res['verified'])) {
            $tx = is_array($res['transaction'] ?? null) ? $res['transaction'] : [];
            $paid = $orderModel->markOrderPaid((int) $order['id'], [
                'gateway' => (string) ($res['mode'] ?? ''),
                'order_code' => (string) $order['order_code'],
                'external_tx_id' => isset($tx['transaction_id']) ? (string) $tx['transaction_id'] : '',
                'amount' => $tx['amount'] ?? null,
                'description' => ($res['mode'] ?? '') === 'sepay_live'
                    ? VietQrBankService::buildTransferMemo((string) $order['order_code'])
                    : (string) ($tx['description'] ?? ''),
                'paid_at' => !empty($tx['when']) ? (string) $tx['when'] : date('Y-m-d H:i:s'),
            ]);
            if (empty($paid['ok'])) {
                $this->jsonResponse('error', 409, ['payment_status' => $order['payment_status']], $paid['message']);
            }
            $this->jsonResponse('success', 200, [
                'payment_status' => 'paid',
                'mode' => $res['mode'],
            ], $res['message']);
        }

        $this->jsonResponse('error', 402, [
            'payment_status' => $order['payment_status'],
            'mode' => (string) ($res['mode'] ?? 'pending_bank'),
        ], $res['message']);
    }

    private function processBankWebhookTransactions(array $records, string $gateway, string $rawBody, int $ttlHours): array
    {
        if (empty($records)) {
            return [];
        }

        $orderModel = $this->model('OrderModel');
        $pendingOrders = $orderModel->getPendingVietQrOrders($ttlHours);
        $dbOffset = $gateway === 'sepay_webhook' ? SePayService::dbOffsetMinutes($orderModel->getConnection()) : null;
        $usedTids = $orderModel->getUsedExternalTransactionIds();
        $matchedCodes = [];

        foreach ($pendingOrders as $ord) {
            $eligibleRecords = $gateway === 'sepay_webhook'
                ? SePayService::filterForOrder($records, (string) ($ord['created_at'] ?? ''), $ttlHours, $dbOffset)
                : $records;
            $hit = CassoService::matchOrderTransaction(
                $eligibleRecords,
                (string) $ord['order_code'],
                (int) $ord['total_amount'],
                $usedTids
            );
            if ($hit === null) {
                continue;
            }
            $paid = $orderModel->markOrderPaid((int) $ord['id'], [
                'gateway' => $gateway,
                'order_code' => (string) $ord['order_code'],
                'external_tx_id' => isset($hit['transaction_id']) ? (string) $hit['transaction_id'] : '',
                'amount' => $hit['amount'] ?? null,
                'description' => $gateway === 'sepay_webhook'
                    ? VietQrBankService::buildTransferMemo((string) $ord['order_code'])
                    : (string) ($hit['description'] ?? ''),
                'raw_payload' => $gateway === 'sepay_webhook' ? null : $rawBody,
                'paid_at' => !empty($hit['when']) ? (string) $hit['when'] : date('Y-m-d H:i:s'),
            ]);
            if (!empty($paid['ok'])) {
                $usedTids[(string) $hit['transaction_id']] = true;
                $matchedCodes[] = (string) $ord['order_code'];
            }
        }

        return $matchedCodes;
    }

    public function cassoWebhook(): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->jsonResponse('error', 405, [], 'Method Not Allowed');
        }

        $token = (string) ($_SERVER['HTTP_SECURE_TOKEN'] ?? $_SERVER['HTTP_X_SECURE_TOKEN'] ?? '');
        if (!CassoService::verifyWebhookToken($token)) {
            $this->jsonResponse('error', 401, [], 'Invalid Casso Webhook token.');
        }

        $rawBody = App::getRawBody();
        if (strlen($rawBody) > 1048576) {
            $this->jsonResponse('error', 413, [], 'Webhook payload vượt quá giới hạn 1MB.');
        }
        $records = CassoService::extractWebhookTransactions($rawBody);
        $matchedCodes = $this->processBankWebhookTransactions(
            $records,
            'casso_webhook',
            $rawBody,
            CassoService::getConfig()['payment_ttl_hours']
        );

        $this->jsonResponse('success', 200, ['matched' => $matchedCodes], 'Webhook processed.');
    }

    public function sepayWebhook(): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->jsonResponse('error', 405, [], 'Method Not Allowed');
        }

        $authHeader = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['HTTP_X_SECRET_KEY'] ?? '');
        if (!SePayService::verifyWebhookAuth($authHeader)) {
            $this->jsonResponse('error', 401, [], 'Invalid SePay Webhook secret.');
        }

        $rawBody = App::getRawBody();
        if (strlen($rawBody) > 1048576) {
            $this->jsonResponse('error', 413, [], 'Webhook payload vượt quá giới hạn 1MB.');
        }
        $records = SePayService::extractWebhookTransactions($rawBody);
        $matchedCodes = $this->processBankWebhookTransactions(
            $records,
            'sepay_webhook',
            $rawBody,
            SePayService::getConfig()['payment_ttl_hours']
        );

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'status' => 'success',
            'code' => 200,
            'data' => ['matched' => $matchedCodes],
            'message' => 'SePay webhook processed.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function resolveCurrentUser(): ?array
    {
        return Rbac::currentUser();
    }

    public function vnpaySandbox(): void
    {
        $code = trim((string) ($_GET['code'] ?? ''));
        $orderModel = $this->model('OrderModel');
        $user = $this->resolveCurrentUser();
        if (is_array($user) && strtolower(trim((string) ($user['role'] ?? ''))) === 'staff') {
            http_response_code(403);
            $this->redirect('?c=staff&a=index');
        }
        $order = $code !== '' ? $orderModel->getOrderByCodeForViewer($code, $user ? (int) $user['id'] : null) : null;

        if (!$order) {
            $this->redirect('?c=order&a=orders');
        }
        if (!VnPayService::canRetryOrder($order)) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode((string) $order['order_code']));
        }

        if (VnPayService::isLocalSandboxOrder($order)) {
            if (!VnPayService::isLocalSandboxAllowed($orderModel->getConnection())) {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode((string) $order['order_code']) . '&vnpay=error&vnpay_msg=' . urlencode('Cổng mô phỏng VNPay cục bộ chỉ hoạt động ở môi trường Local Demo cô lập.'));
            }
            $successParams = VnPayService::buildSignedLocalReturnParams((string) $order['order_code'], (int) $order['total_amount'], '00');
            $cancelParams = VnPayService::buildSignedLocalReturnParams((string) $order['order_code'], (int) $order['total_amount'], '24');

            $this->view('pages/vnpay-sandbox', [
                'pageTitle' => 'VNPay Sandbox – Thanh toán thử nghiệm (Local Demo) | BakeMate',
                'activeNav' => 'orders',
                'order' => $order,
                'successUrl' => App::url('?c=order&a=vnpayLocalComplete&' . http_build_query($successParams)),
                'cancelUrl' => App::url('?c=order&a=vnpayLocalComplete&' . http_build_query($cancelParams)),
            ]);
            return;
        }

        $isOrderRemoteSandbox = VnPayService::isRemoteSandboxOrder($order);
        if ($isOrderRemoteSandbox && !VnPayService::isSandboxUrl()) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode((string) $order['order_code']) . '&vnpay=error&vnpay_msg=' . urlencode('Đơn hàng VNPay Sandbox không thể thanh toán qua cổng Live.'));
        }
        if (!$isOrderRemoteSandbox && VnPayService::isSandboxUrl()) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode((string) $order['order_code']) . '&vnpay=error&vnpay_msg=' . urlencode('Đơn hàng VNPay Live không thể thanh toán qua cổng Sandbox.'));
        }

        $returnUrl = VnPayService::paymentReturnUrl($user);
        if ($returnUrl !== null) {
            $vnpUrl = VnPayService::buildPaymentUrl(
                (string) $order['order_code'],
                (int) $order['total_amount'],
                $returnUrl,
                $this->resolveClientIp()
            );
            if ($vnpUrl === '') {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode((string) $order['order_code']) . '&vnpay=error&vnpay_msg=' . urlencode('Không thể khởi tạo liên kết thanh toán VNPay (kiểm tra cấu hình và giá trị tối thiểu 5.000 ₫).'));
            }
            header('Location: ' . $vnpUrl);
            exit;
        }

        $this->redirect('?c=order&a=orderSuccess&code=' . urlencode((string) $order['order_code']) . '&vnpay=error&vnpay_msg=' . urlencode('Cổng VNPay chưa sẵn sàng hoặc tài khoản chưa thuộc phạm vi QA Sandbox.'));
    }

    /**
     * Luồng hoàn tất mô phỏng VNPay cục bộ riêng biệt — CHỈ hoạt động khi App::isLocalDemoMode() bật ở môi trường cô lập.
     * Tuyệt đối bị khóa ngoài môi trường Local Demo (không hoạt động trên Hosting).
     */
    public function vnpayLocalComplete(): void
    {
        $orderModel = $this->model('OrderModel');
        $user = $this->resolveCurrentUser();
        if (is_array($user) && strtolower(trim((string) ($user['role'] ?? ''))) === 'staff') {
            http_response_code(403);
            $this->redirect('?c=staff&a=index');
        }
        $orderCode = trim((string) ($_GET['vnp_TxnRef'] ?? ''));
        if (!VnPayService::isLocalSandboxAllowed($orderModel->getConnection())) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode('Luồng mô phỏng VNPay cục bộ bị vô hiệu hóa ngoài môi trường Local Demo.'));
        }

        $verify = VnPayService::verifyReturnParams($_GET, $orderModel->getConnection());
        $orderCode = (string) ($verify['order_code'] ?? $orderCode);
        if (empty($verify['valid_sig']) || empty($verify['is_local_sandbox'])) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=invalid&vnpay_msg=' . urlencode($verify['message'] ?? 'Chữ ký mô phỏng VNPay cục bộ không hợp lệ.'));
        }

        $order = $orderModel->getOrderByCodeForViewer($orderCode, $user ? (int) $user['id'] : null);
        if (!$order || !VnPayService::isLocalSandboxOrder($order)) {
            $this->redirect('?c=order&a=orders');
        }
        if ($verify['amount'] === null || (int) $verify['amount'] !== (int) $order['total_amount']) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode('Số tiền phản hồi mô phỏng VNPay không khớp đơn hàng.'));
        }

        if (!empty($verify['success'])) {
            $txNo = trim((string) ($verify['transaction_no'] ?? ''));
            if ($txNo === '' || $txNo === '0') {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode('Thiếu mã giao dịch mô phỏng VNPay cục bộ.'));
            }
            $paid = $orderModel->markOrderPaid((int) $order['id'], [
                'gateway' => 'vnpay_local_sandbox',
                'order_code' => (string) ($verify['order_code'] ?? ''),
                'external_tx_id' => $txNo,
                'amount' => $verify['amount'],
                'description' => 'VNPay Local Sandbox ' . $order['order_code'] . ' (' . ($verify['bank_code'] ?? 'NCB') . ')',
                'raw_payload' => json_encode($_GET, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            if (empty($paid['ok'])) {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode($paid['message']));
            }
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=success&vnpay_msg=' . urlencode('Đã hoàn tất thanh toán thử nghiệm VNPay Local Sandbox (không dùng tiền thật, Mã GD: ' . $txNo . ').'));
        }

        $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=failed&vnpay_msg=' . urlencode($verify['message'] ?? 'Giao dịch mô phỏng VNPay cục bộ đã bị hủy.'));
    }

    protected function emitVnpayIpnJson(array $payload): never
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * VNPay Return URL: CHỈ xác thực và hiển thị kết quả cho người dùng (read-only).
     * Tuyệt đối KHÔNG tự cập nhật trạng thái thanh toán trong DB (IPN chịu trách nhiệm cập nhật DB).
     */
    public function vnpayReturn(): void
    {
        $orderModel = $this->model('OrderModel');
        $verify = VnPayService::verifyReturnParams($_GET, $orderModel->getConnection());
        $orderCode = (string) ($verify['order_code'] ?? ($_GET['vnp_TxnRef'] ?? ''));

        if (empty($verify['valid_sig'])) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=invalid&vnpay_msg=' . urlencode($verify['message'] ?? 'Chữ ký VNPay không hợp lệ.'));
        }

        $order = $orderModel->getOrderByCode($orderCode);
        if (!$order || !VnPayService::isVnPayOrder($order)) {
            $this->redirect('?c=order&a=orders');
        }

        if ($verify['amount'] === null || (int) $verify['amount'] !== (int) $order['total_amount']) {
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode('Số tiền phản hồi từ VNPay không khớp với đơn hàng.'));
        }

        $isOrderSandbox = VnPayService::isSandboxOrder($order);
        $label = $isOrderSandbox
            ? 'VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật'
            : 'VNPay';

        if (!empty($verify['success'])) {
            $txNo = trim((string) ($verify['transaction_no'] ?? ''));
            if ($txNo === '' || $txNo === '0') {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode('Thiếu mã giao dịch hợp lệ từ VNPay.'));
            }
            if (($order['payment_status'] ?? '') === 'paid') {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=success&vnpay_msg=' . urlencode('Đã xác nhận thanh toán ' . $label . ' qua IPN (Mã GD: ' . $txNo . ').'));
            }
            if (VnPayService::isRemoteSandboxOrder($order) && !VnPayService::isSandboxEnabled()) {
                $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=error&vnpay_msg=' . urlencode('Chế độ VNPay Sandbox hiện đang tắt (VNPAY_SANDBOX_ENABLED=0), đơn hàng thử nghiệm đang chờ sẽ không được cập nhật tự động.'));
            }
            $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=pending_ipn&vnpay_msg=' . urlencode($label . ' đã phản hồi thành công (Mã GD: ' . $txNo . '). Hệ thống đang chờ xác nhận IPN từ VNPay để cập nhật trạng thái đơn hàng.'));
        }

        $this->redirect('?c=order&a=orderSuccess&code=' . urlencode($orderCode) . '&vnpay=failed&vnpay_msg=' . urlencode($verify['message'] ?? 'Giao dịch VNPay không thành công.'));
    }

    /**
     * VNPay IPN URL: Kênh server-to-server duy nhất cập nhật trạng thái thanh toán VNPay vào DB.
     * Chính sách khi tắt Sandbox (VNPAY_SANDBOX_ENABLED=0): từ chối chốt đơn Sandbox pending bằng RspCode=99 (fail-closed).
     */
    public function vnpayIpn(): void
    {
        $orderModel = $this->model('OrderModel');
        $verify = VnPayService::verifyReturnParams($_GET, $orderModel->getConnection());
        if (empty($verify['valid_sig'])) {
            $this->emitVnpayIpnJson(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        $order = $orderModel->getOrderByCode((string) ($verify['order_code'] ?? ''));
        if (!$order) {
            $this->emitVnpayIpnJson(['RspCode' => '01', 'Message' => 'Order not found']);
        }
        if (!VnPayService::isVnPayOrder($order) || VnPayService::isLocalSandboxOrder($order)) {
            $this->emitVnpayIpnJson(['RspCode' => '99', 'Message' => 'Order is not eligible for remote VNPay IPN']);
        }
        $isOrderSandbox = VnPayService::isRemoteSandboxOrder($order);
        if ($isOrderSandbox && (!VnPayService::isSandboxUrl() || !VnPayService::isSandboxEnabled())) {
            $this->emitVnpayIpnJson(['RspCode' => '99', 'Message' => 'VNPay Sandbox is disabled']);
        }
        if (!$isOrderSandbox && VnPayService::isSandboxUrl()) {
            $this->emitVnpayIpnJson(['RspCode' => '99', 'Message' => 'Sandbox callback cannot settle a live order']);
        }
        if ($verify['amount'] === null || (int) $verify['amount'] !== (int) $order['total_amount']) {
            $this->emitVnpayIpnJson(['RspCode' => '04', 'Message' => 'Invalid amount']);
        }
        if (($order['status'] ?? '') === 'cancelled') {
            $this->emitVnpayIpnJson(['RspCode' => '99', 'Message' => 'Order already cancelled']);
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            $this->emitVnpayIpnJson(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        }

        if (!empty($verify['success'])) {
            $txNo = trim((string) ($verify['transaction_no'] ?? ''));
            if ($txNo === '' || $txNo === '0') {
                $this->emitVnpayIpnJson(['RspCode' => '99', 'Message' => 'Missing valid VNPay transaction number']);
            }
            $gateway = $isOrderSandbox ? 'vnpay_sandbox_ipn' : 'vnpay_ipn';
            $paid = $orderModel->markOrderPaid((int) $order['id'], [
                'gateway' => $gateway,
                'order_code' => (string) ($verify['order_code'] ?? ''),
                'external_tx_id' => $txNo,
                'amount' => $verify['amount'],
                'description' => ($isOrderSandbox ? 'VNPay Sandbox IPN ' : 'VNPay IPN ') . $order['order_code'],
                'raw_payload' => json_encode($_GET, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            if (empty($paid['ok'])) {
                $this->emitVnpayIpnJson(['RspCode' => '99', 'Message' => $paid['message']]);
            }
        }

        $this->emitVnpayIpnJson(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }

    public function ajaxRequestCancel(): void
    {
        $this->requirePostJson();
        Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();
        $orderId = (int) ($in['order_id'] ?? 0);
        $reason = trim((string) ($in['reason'] ?? ''));
        $user = Rbac::currentUser();

        $orderModel = $this->model('OrderModel');
        $res = $orderModel->requestCancelOrder($orderId, $user ? (int) $user['id'] : null, $reason);
        if (!$res['ok']) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }
}
