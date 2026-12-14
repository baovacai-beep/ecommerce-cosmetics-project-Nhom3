<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'User.php';

class Admin extends User
{
    protected string $role = 'admin';

    public function __construct(int $id, string $fullName, string $email, string $phone = '')
    {
        parent::__construct($id, $fullName, $email, $phone);
    }

    public function getRoleLabel(): string
    {
        return 'Quản trị viên';
    }

    public function getPermissions(): array
    {
        return [
            'admin.dashboard',
            'admin.orders',
            'admin.products',
            'admin.recipes',
            'admin.coupons',
            'admin.blog',
            'admin.reviews',
            'admin.contacts',
            'admin.chatbot',
            'admin.users',
            'admin.create_admin',
            'admin.security_logs',
        ];
    }
}
