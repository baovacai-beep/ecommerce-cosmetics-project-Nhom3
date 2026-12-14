<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'AbstractPaymentMethod.php';

class EWalletPayment extends AbstractPaymentMethod
{
    public const SUPPORTED_PROVIDERS = ['MoMo', 'VNPAY', 'VNPAY_SANDBOX', 'VNPAY_LOCAL_SANDBOX', 'ZaloPay'];

    private string $provider = 'MoMo';

    public function __construct(string $provider = 'MoMo')
    {
        $this->setProvider($provider);
    }

    public function setProvider(string $provider): void
    {
        $normalized = strtolower(trim($provider));
        foreach (self::SUPPORTED_PROVIDERS as $supported) {
            if (strtolower($supported) === $normalized) {
                $this->provider = $supported;
                return;
            }
        }
        $this->provider = 'MoMo';
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getMethodCode(): string
    {
        return 'ewallet';
    }

    public function getDisplayName(): string
    {
        return 'Ví điện tử (' . $this->provider . ')';
    }

    protected function executePayment(string $orderCode, int $amount): array
    {
        $upper = strtoupper($this->provider);
        if (in_array($upper, ['VNPAY', 'VNPAY_SANDBOX', 'VNPAY_LOCAL_SANDBOX'], true)) {
            $isSandbox = $upper !== 'VNPAY';
            return $this->buildPayResult(
                'pending_verify',
                'Đơn hàng ' . $orderCode . ' đã tạo. Vui lòng hoàn tất thanh toán qua ' . ($isSandbox ? 'VNPay Sandbox (thử nghiệm, không dùng tiền thật).' : 'cổng VNPay.'),
                [
                    'order_code' => $orderCode,
                    'method' => $this->getMethodCode(),
                    'provider' => $upper,
                    'amount' => $amount,
                    'currency' => $this->getCurrency(),
                    'requires_redirect' => true,
                ]
            );
        }

        return $this->buildPayResult(
            'pending_verify',
            'Ví điện tử ' . $this->provider . ' chưa được tích hợp để xác nhận thanh toán.',
            [
                'order_code' => $orderCode,
                'method' => $this->getMethodCode(),
                'provider' => $this->provider,
                'amount' => $amount,
                'currency' => $this->getCurrency(),
            ]
        );
    }
}
