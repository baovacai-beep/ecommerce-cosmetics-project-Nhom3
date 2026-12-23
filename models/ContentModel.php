<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Model.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'ProductModel.php';

/**
 * ContentModel
 * Quản lý Blog, Danh sách yêu thích (Wishlist), Liên hệ (Contacts),
 * Khuyến mãi (Coupons), Kiểm duyệt Đánh giá và Thống kê Dashboard Admin/Staff.
 */
class ContentModel extends Model
{
    public function getBlogPosts(string $category = 'all', string $q = '', bool $includeUnpublished = false, string $sort = 'featured'): array
    {
        $sql = 'SELECT * FROM blog_posts WHERE 1=1';
        $params = [];
        if (!$includeUnpublished) {
            $sql .= ' AND is_published = 1';
        }
        if ($category !== '' && $category !== 'all' && $category !== 'Tất cả') {
            $sql .= ' AND category = ?';
            $params[] = $category;
        }
        $orderSql = match ($sort) {
            'newest' => ' ORDER BY id DESC',
            'oldest' => ' ORDER BY id ASC',
            default => ' ORDER BY id ASC',
        };
        $sql .= $orderSql;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $qNorm = ProductModel::normalizeSearch($q);
        $out = [];
        foreach ($rows as $row) {
            $steps = json_decode((string) ($row['steps_json'] ?? '[]'), true);
            $row['steps'] = is_array($steps) ? $steps : [];
            $gallery = json_decode((string) ($row['gallery_json'] ?? '[]'), true);
            $row['gallery'] = is_array($gallery) && !empty($gallery) ? $gallery : [$row['image_path']];
            $content = json_decode((string) ($row['content_json'] ?? ''), true);
            $row['content'] = is_array($content) ? $content : null;
            if ($qNorm !== '') {
                $hay = ProductModel::normalizeSearch($row['title'] . ' ' . $row['category'] . ' ' . $row['keywords_text'] . ' ' . $row['excerpt']);
                if (!str_contains($hay, $qNorm)) {
                    continue;
                }
            }
            $out[] = $row;
        }
        return $out;
    }

    public function getBlogPost(string|int $idOrSlug): ?array
    {
        $val = trim((string) $idOrSlug);
        $stmt = ctype_digit($val)
            ? $this->db->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1')
            : $this->db->prepare('SELECT * FROM blog_posts WHERE slug = ? LIMIT 1');
        $stmt->execute([ctype_digit($val) ? (int) $val : $val]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $steps = json_decode((string) ($row['steps_json'] ?? '[]'), true);
        $row['steps'] = is_array($steps) ? $steps : [];
        $gallery = json_decode((string) ($row['gallery_json'] ?? '[]'), true);
        $row['gallery'] = is_array($gallery) && !empty($gallery) ? $gallery : [$row['image_path']];
        $content = json_decode((string) ($row['content_json'] ?? ''), true);
        $row['content'] = is_array($content) ? $content : null;
        return $row;
    }

    public function saveBlogPost(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        $title = trim((string) ($data['title'] ?? ''));
        $category = trim((string) ($data['category'] ?? 'Kiến thức làm bánh')) ?: 'Kiến thức làm bánh';
        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        if (mb_strlen($title, 'UTF-8') < 4 || mb_strlen($excerpt, 'UTF-8') < 10) {
            return ['ok' => false, 'message' => 'Tiêu đề (tối thiểu 4 ký tự) và tóm tắt (tối thiểu 10 ký tự) không được để trống.'];
        }
        $author = trim((string) ($data['author'] ?? 'BakeMate Studio')) ?: 'BakeMate Studio';
        $readTime = trim((string) ($data['read_time'] ?? '5 phút đọc')) ?: '5 phút đọc';
        $diff = trim((string) ($data['difficulty'] ?? 'Dễ')) ?: 'Dễ';
        $image = trim((string) ($data['image_path'] ?? 'images/about-baking.jpg')) ?: 'images/about-baking.jpg';
        $recipeSlug = trim((string) ($data['recipe_slug'] ?? '')) ?: null;
        if (array_key_exists('is_published', $data)) {
            $parsedPub = Model::parseBoolFlagStrict($data['is_published']);
            if ($parsedPub === null) {
                return ['ok' => false, 'message' => 'Trạng thái hiển thị bài viết không hợp lệ.'];
            }
            $isPublished = $parsedPub ? 1 : 0;
        } else {
            $isPublished = 1;
        }
        $steps = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['steps_text'] ?? '')))));
        $stepsJson = json_encode($steps, JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            $current = $this->getBlogPost($id);
            if (!$current) {
                return ['ok' => false, 'message' => 'Không tìm thấy bài viết cần chỉnh sửa.'];
            }
            $contentClause = '';
            $contentValues = [];
            if (isset($data['editorial_text'])) {
                $text = json_decode((string) $data['editorial_text'], true);
                if (!is_array($text) || !is_array($current['content'] ?? null)) {
                    return ['ok' => false, 'message' => 'Không đọc được nội dung có cấu trúc của bài viết.'];
                }
                $content = $current['content'];
                foreach ($text as $path => $value) {
                    if (!is_string($value) || !preg_match(
                        '/^(?:hero_caption|yield_note|intro_title|mistakes_title|(?:intro_paragraphs|tips|conclusion)\.\d+|prep_groups\.\d+\.(?:label|items\.\d+)|step_blocks\.\d+\.(?:title|caption|video_label|paragraphs\.\d+)|mistakes\.\d+\.(?:label|desc))$/D',
                        (string) $path
                    )) {
                        return ['ok' => false, 'message' => 'Trường nội dung bài viết không hợp lệ.'];
                    }
                    $field = &$content;
                    foreach (explode('.', $path) as $segment) {
                        if (!is_array($field) || !array_key_exists($segment, $field)) {
                            return ['ok' => false, 'message' => 'Nội dung bài viết đã thay đổi. Hãy mở lại trình sửa.'];
                        }
                        $field = &$field[$segment];
                    }
                    if (!is_string($field)) {
                        return ['ok' => false, 'message' => 'Trường nội dung bài viết không phải văn bản.'];
                    }
                    $field = trim($value);
                    unset($field);
                }
                $contentClause = ', content_json = ?';
                $contentValues[] = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
            $this->db->prepare(
                'UPDATE blog_posts SET title = ?, category = ?, excerpt = ?, author = ?, read_time = ?, difficulty = ?, image_path = ?, recipe_slug = ?, steps_json = ?, is_published = ?' . $contentClause . ' WHERE id = ?'
            )->execute([$title, $category, $excerpt, $author, $readTime, $diff, $image, $recipeSlug, $stepsJson, $isPublished, ...$contentValues, $id]);
        } else {
            $slug = 'post-' . preg_replace('/[^a-z0-9]+/', '-', ProductModel::normalizeSearch($title)) . '-' . time() . '-' . bin2hex(random_bytes(3));
            $this->db->prepare(
                'INSERT INTO blog_posts (slug, recipe_slug, title, category, read_time, difficulty, author, published_at_label, image_path, keywords_text, excerpt, steps_json, is_published)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([trim($slug, '-'), $recipeSlug, $title, $category, $readTime, $diff, $author, date('d/m/Y'), $image, $category, $excerpt, $stepsJson, $isPublished]);
            $id = (int) $this->db->lastInsertId();
        }
        return ['ok' => true, 'id' => $id, 'message' => 'Đã lưu bài viết Blog thành công!'];
    }

    public function toggleBlogVisibility(int $id): array
    {
        $stmt = $this->db->prepare('SELECT is_published FROM blog_posts WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Không tìm thấy bài viết.'];
        }
        $next = !empty($row['is_published']) ? 0 : 1;
        $this->db->prepare('UPDATE blog_posts SET is_published = ? WHERE id = ?')->execute([$next, $id]);
        return ['ok' => true, 'is_published' => (bool) $next, 'message' => $next ? 'Đã hiển thị bài viết.' : 'Đã ẩn bài viết.'];
    }

    public function getWishlistIds(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->db->prepare('SELECT product_id FROM wishlist_items WHERE user_id = ? ORDER BY id DESC');
            $stmt->execute([$userId]);
            return array_map('intval', array_column($stmt->fetchAll(), 'product_id'));
        }
        return [];
    }

    public function mergeGuestWishlistToDb(int $userId): void
    {
        // Legacy Guest wishlist must not be silently imported after login.
        unset($_SESSION['bakemate_wishlist']);
    }

    public function toggleWishlist(?int $userId, int $productId): array
    {
        if ($userId === null || $userId <= 0) {
            return ['ok' => false, 'code' => 401, 'message' => 'Vui lòng đăng nhập để sử dụng danh sách yêu thích.'];
        }
        $ids = $this->getWishlistIds($userId);
        $added = !in_array($productId, $ids, true);

        if ($added) {
            $chk = $this->db->prepare('SELECT id FROM products WHERE id = ? AND is_hidden = 0 LIMIT 1');
            $chk->execute([$productId]);
            if (!$chk->fetch()) {
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy sản phẩm đang hiển thị.'];
            }
            $this->db->prepare($this->insertIgnoreVerb() . ' wishlist_items (user_id, product_id) VALUES (?, ?)')->execute([$userId, $productId]);
        } else {
            $this->db->prepare('DELETE FROM wishlist_items WHERE user_id = ? AND product_id = ?')->execute([$userId, $productId]);
        }

        $nextIds = $this->getWishlistIds($userId);
        if ($added && !in_array($productId, $nextIds, true)) {
            return ['ok' => false, 'code' => 500, 'message' => 'Không thể lưu sản phẩm vào danh sách yêu thích. Vui lòng thử lại.'];
        }
        return [
            'ok' => true,
            'code' => 200,
            'added' => $added,
            'count' => count($nextIds),
            'ids' => $nextIds,
            'message' => $added ? 'Đã thêm sản phẩm vào danh sách yêu thích.' : 'Đã bỏ sản phẩm khỏi danh sách yêu thích.',
        ];
    }

    public function getWishlistProducts(?int $userId): array
    {
        $ids = $this->getWishlistIds($userId);
        if (empty($ids)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, b.name AS brand_name,
                    v.price AS default_price, v.old_price AS default_old_price,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN brands b ON b.id = p.brand_id
             LEFT JOIN product_variants v ON v.product_id = p.id AND v.option_index = 0
             WHERE p.id IN ({$ph}) AND p.is_hidden = 0"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    public function saveContact(array $data, ?int $userId = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO contacts (user_id, full_name, email, phone, topic, message, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            trim((string) ($data['full_name'] ?? '')),
            trim((string) ($data['email'] ?? '')),
            trim((string) ($data['phone'] ?? '')) ?: null,
            trim((string) ($data['topic'] ?? 'Tư vấn sản phẩm')),
            trim((string) ($data['message'] ?? '')),
            'new',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function hasContactMessagesTable(): bool
    {
        return $this->tableExists('contact_messages');
    }

    public function getAllContacts(): array
    {
        $hasMsgTable = $this->hasContactMessagesTable();
        $msgSub = $hasMsgTable
            ? ', (SELECT COUNT(*) FROM contact_messages cm WHERE cm.contact_id = c.id) AS message_count,
               (SELECT cm2.created_at FROM contact_messages cm2 WHERE cm2.contact_id = c.id ORDER BY cm2.id DESC LIMIT 1) AS last_message_at'
            : ', 0 AS message_count, NULL AS last_message_at';

        if ($this->columnExists('contacts', 'handled_by')) {
            return $this->db->query(
                "SELECT c.*, u.full_name AS handled_by_name{$msgSub}
                 FROM contacts c
                 LEFT JOIN users u ON u.id = c.handled_by
                 ORDER BY c.updated_at DESC, c.id DESC"
            )->fetchAll();
        }
        return $this->db->query("SELECT c.*{$msgSub} FROM contacts c ORDER BY c.id DESC")->fetchAll();
    }

    public function getContactById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $hasMsgTable = $this->hasContactMessagesTable();
        $msgSub = $hasMsgTable
            ? ', (SELECT COUNT(*) FROM contact_messages cm WHERE cm.contact_id = c.id) AS message_count'
            : ', 0 AS message_count';

        if ($this->columnExists('contacts', 'handled_by')) {
            $stmt = $this->db->prepare(
                "SELECT c.*, u.full_name AS handled_by_name{$msgSub}
                 FROM contacts c
                 LEFT JOIN users u ON u.id = c.handled_by
                 WHERE c.id = ?
                 LIMIT 1"
            );
        } else {
            $stmt = $this->db->prepare("SELECT c.*{$msgSub} FROM contacts c WHERE c.id = ? LIMIT 1");
        }
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function getContactsForUser(int $userId, int $limit = 30): array
    {
        if ($userId <= 0) {
            return [];
        }
        $lim = max(1, min(50, $limit));
        $hasMsgTable = $this->hasContactMessagesTable();
        $msgCols = $hasMsgTable
            ? ', (SELECT COUNT(*) FROM contact_messages cm WHERE cm.contact_id = c.id) AS message_count,
               (SELECT cm2.message FROM contact_messages cm2 WHERE cm2.contact_id = c.id ORDER BY cm2.id DESC LIMIT 1) AS last_message_text,
               (SELECT cm3.sender_role FROM contact_messages cm3 WHERE cm3.contact_id = c.id ORDER BY cm3.id DESC LIMIT 1) AS last_message_role,
               (SELECT cm4.created_at FROM contact_messages cm4 WHERE cm4.contact_id = c.id ORDER BY cm4.id DESC LIMIT 1) AS last_message_at'
            : ', 0 AS message_count, NULL AS last_message_text, NULL AS last_message_role, NULL AS last_message_at';

        // Tuyệt đối KHÔNG truy vấn staff_reply / handled_by (ghi chú nội bộ) cho phía khách hàng
        $stmt = $this->db->prepare(
            "SELECT c.id, c.full_name, c.email, c.phone, c.topic, c.message, c.status, c.created_at, c.updated_at{$msgCols}
             FROM contacts c
             WHERE c.user_id = ?
             ORDER BY c.updated_at DESC, c.id DESC
             LIMIT {$lim}"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getContactMessagesPage(int $contactId, int $afterId = 0, int $limit = 100): array
    {
        if ($contactId <= 0 || !$this->hasContactMessagesTable()) {
            return ['messages' => [], 'has_more' => false];
        }
        $lim = max(1, min(100, $limit));
        $fetchLim = $lim + 1;
        $after = max(0, $afterId);
        $stmt = $this->db->prepare(
            "SELECT id, contact_id, sender_user_id, sender_role, sender_name, message, created_at
             FROM contact_messages
             WHERE contact_id = ? AND id > ?
             ORDER BY id ASC
             LIMIT {$fetchLim}"
        );
        $stmt->execute([$contactId, $after]);
        $rows = $stmt->fetchAll();
        $hasMore = count($rows) > $lim;
        if ($hasMore) {
            $rows = array_slice($rows, 0, $lim);
        }
        return ['messages' => $rows, 'has_more' => $hasMore];
    }

    public function getContactMessages(int $contactId, int $afterId = 0, int $limit = 100): array
    {
        return $this->getContactMessagesPage($contactId, $afterId, $limit)['messages'];
    }

    public function getContactThreadForStaff(int $contactId, int $afterId = 0, int $limit = 100): ?array
    {
        $contact = $this->getContactById($contactId);
        if (!$contact) {
            return null;
        }
        $contact['is_registered_customer'] = !empty($contact['user_id']);
        $page = $this->getContactMessagesPage($contactId, $afterId, $limit);
        return [
            'contact' => $contact,
            'messages' => $page['messages'],
            'has_more' => $page['has_more'],
            'chat_supported' => $this->hasContactMessagesTable(),
        ];
    }

    public function getContactThreadForCustomer(int $contactId, int $userId, int $afterId = 0, int $limit = 100): ?array
    {
        if ($contactId <= 0 || $userId <= 0) {
            return null;
        }
        // Tuyệt đối chỉ trả về hội thoại thuộc sở hữu user_id đang đăng nhập và KHÔNG lộ staff_reply nội bộ
        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, phone, topic, message, status, created_at, updated_at
             FROM contacts
             WHERE id = ? AND user_id = ?
             LIMIT 1'
        );
        $stmt->execute([$contactId, $userId]);
        $contact = $stmt->fetch();
        if (!is_array($contact)) {
            return null;
        }
        $page = $this->getContactMessagesPage($contactId, $afterId, $limit);
        return [
            'contact' => $contact,
            'messages' => $page['messages'],
            'has_more' => $page['has_more'],
            'chat_supported' => $this->hasContactMessagesTable(),
        ];
    }

    public function addContactMessage(int $contactId, array $actor, string $message, bool $requireOwner = false): array
    {
        if ($contactId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã hội thoại hỗ trợ không hợp lệ.'];
        }
        if (!$this->hasContactMessagesTable()) {
            return ['ok' => false, 'code' => 503, 'message' => 'Hệ thống chưa khởi tạo bảng hội thoại hỗ trợ (contact_messages).'];
        }
        $cleanMsg = trim($message);
        if ($cleanMsg === '' || mb_strlen($cleanMsg, 'UTF-8') > 2000) {
            return ['ok' => false, 'code' => 422, 'message' => 'Nội dung tin nhắn phải từ 1 đến 2.000 ký tự.'];
        }

        $actorId = (int) ($actor['id'] ?? 0);
        $rawRole = strtolower(trim((string) ($actor['role'] ?? 'customer')));
        $senderRole = in_array($rawRole, ['customer', 'staff', 'admin'], true) ? $rawRole : 'customer';
        $senderName = mb_substr(trim((string) ($actor['full_name'] ?? '')) ?: 'Thành viên BakeMate', 0, 120, 'UTF-8');
        if ($actorId <= 0) {
            return ['ok' => false, 'code' => 401, 'message' => 'Phiên đăng nhập không hợp lệ.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $cStmt = $this->db->prepare('SELECT id, user_id, status FROM contacts WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $cStmt->execute([$contactId]);
            $contact = $cStmt->fetch();
            if (!is_array($contact)) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy yêu cầu hỗ trợ.'];
            }

            $ownerUserId = (int) ($contact['user_id'] ?? 0);
            if ($requireOwner) {
                if ($ownerUserId !== $actorId) {
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy hội thoại hỗ trợ thuộc tài khoản của bạn.'];
                }
            } else {
                if ($ownerUserId <= 0) {
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 422, 'message' => 'Yêu cầu này do khách chưa đăng nhập gửi nên không có hộp thư trò chuyện trên web. Vui lòng liên hệ qua SĐT/Email và lưu ghi chú nội bộ.'];
                }
            }

            $ins = $this->db->prepare(
                'INSERT INTO contact_messages (contact_id, sender_user_id, sender_role, sender_name, message, created_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$contactId, $actorId, $senderRole, $senderName, $cleanMsg, $now]);
            $msgId = (int) $this->db->lastInsertId();

            $curStatus = (string) ($contact['status'] ?? 'new');
            $nextStatus = $curStatus;
            if (!$requireOwner) {
                if ($curStatus === 'new') {
                    $nextStatus = 'in_progress';
                }
                if ($this->columnExists('contacts', 'handled_by') && $this->columnExists('contacts', 'handled_at')) {
                    $this->db->prepare('UPDATE contacts SET status = ?, handled_by = ?, handled_at = ?, updated_at = ? WHERE id = ?')
                        ->execute([$nextStatus, $actorId, $now, $now, $contactId]);
                } else {
                    $this->db->prepare('UPDATE contacts SET status = ?, updated_at = ? WHERE id = ?')
                        ->execute([$nextStatus, $now, $contactId]);
                }
            } else {
                if ($curStatus === 'resolved') {
                    $nextStatus = 'in_progress';
                }
                $this->db->prepare('UPDATE contacts SET status = ?, updated_at = ? WHERE id = ?')
                    ->execute([$nextStatus, $now, $contactId]);
            }

            $mStmt = $this->db->prepare('SELECT id, contact_id, sender_user_id, sender_role, sender_name, message, created_at FROM contact_messages WHERE id = ? LIMIT 1');
            $mStmt->execute([$msgId]);
            $msgRow = $mStmt->fetch() ?: [];

            $this->db->commit();

            $updatedContact = $requireOwner
                ? ($this->getContactThreadForCustomer($contactId, $actorId, $msgId)['contact'] ?? null)
                : $this->getContactById($contactId);

            return [
                'ok' => true,
                'code' => 200,
                'message_item' => $msgRow,
                'contact' => $updatedContact,
                'message' => 'Đã gửi tin nhắn thành công.',
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ContentModel::addContactMessage failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'code' => 500, 'message' => 'Không thể gửi tin nhắn lúc này. Vui lòng thử lại sau.'];
        }
    }

    public function updateContact(int $id, string $status, string $reply = '', ?int $actorId = null): bool
    {
        $allowed = ['new', 'in_progress', 'resolved'];
        if ($id <= 0 || !in_array($status, $allowed, true)) {
            return false;
        }
        $existsStmt = $this->db->prepare('SELECT id FROM contacts WHERE id = ? LIMIT 1');
        $existsStmt->execute([$id]);
        if (!$existsStmt->fetch()) {
            return false;
        }
        $cleanReply = trim($reply) ?: null;
        $now = date('Y-m-d H:i:s');
        if ($this->columnExists('contacts', 'handled_by') && $this->columnExists('contacts', 'handled_at')) {
            $stmt = $this->db->prepare('UPDATE contacts SET status = ?, staff_reply = ?, handled_by = ?, handled_at = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$status, $cleanReply, $actorId, $now, $now, $id]);
        } else {
            $stmt = $this->db->prepare('UPDATE contacts SET status = ?, staff_reply = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$status, $cleanReply, $now, $id]);
        }
        return true;
    }

    public function getAllCoupons(): array
    {
        return $this->db->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
    }

    public function saveCoupon(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
            return ['ok' => false, 'message' => 'Mã voucher phải gồm 3–40 ký tự chữ/số không dấu cách.'];
        }
        $scope = ($data['discount_scope'] ?? '') === 'shipping' ? 'shipping' : 'product';
        $type = ($data['discount_type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
        $val = (int) ($data['discount_value'] ?? 0);
        if ($val <= 0 || ($type === 'percent' && $val > 100)) {
            return ['ok' => false, 'message' => $type === 'percent' ? 'Giá trị giảm theo % phải từ 1 đến 100.' : 'Giá trị giảm phải lớn hơn 0 đ.'];
        }
        $minSub = max(0, (int) ($data['min_subtotal'] ?? 0));
        $limit = max(1, (int) ($data['usage_limit'] ?? 100));
        if (array_key_exists('is_active', $data)) {
            $parsedActive = Model::parseBoolFlagStrict($data['is_active']);
            if ($parsedActive === null) {
                return ['ok' => false, 'message' => 'Trạng thái kích hoạt mã ưu đãi không hợp lệ.'];
            }
            $isActive = $parsedActive ? 1 : 0;
        } else {
            $isActive = 1;
        }
        $rawExpired = trim((string) ($data['expired_at'] ?? ''));
        $expiredAt = null;
        if ($rawExpired !== '') {
            $ts = strtotime(str_replace('T', ' ', $rawExpired));
            if ($ts === false) {
                return ['ok' => false, 'message' => 'Thời hạn hiệu lực voucher không hợp lệ.'];
            }
            $expiredAt = date('Y-m-d H:i:s', $ts);
        }
        $desc = trim((string) ($data['description'] ?? 'Ưu đãi thành viên BakeMate')) ?: 'Ưu đãi thành viên BakeMate';

        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }
        try {
            if ($id > 0) {
                $curStmt = $this->db->prepare(
                    'SELECT id, code, discount_scope, used_count FROM coupons WHERE id = ? LIMIT 1' . $this->forUpdateSuffix()
                );
                $curStmt->execute([$id]);
                $existing = $curStmt->fetch();
                if (!$existing) {
                    if ($startedTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    return ['ok' => false, 'message' => 'Không tìm thấy mã ưu đãi cần chỉnh sửa.'];
                }

                $dupStmt = $this->db->prepare('SELECT id FROM coupons WHERE code = ? AND id <> ? LIMIT 1' . $this->forUpdateSuffix());
                $dupStmt->execute([$code, $id]);
                if ($dupStmt->fetch()) {
                    if ($startedTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    return ['ok' => false, 'message' => "Mã voucher {$code} đã tồn tại trên hệ thống."];
                }

                $existingCode = strtoupper(trim((string) ($existing['code'] ?? '')));
                $existingScope = (string) ($existing['discount_scope'] ?? 'product');
                $usedCount = (int) ($existing['used_count'] ?? 0);

                $refStmt = $this->db->prepare(
                    'SELECT 1 FROM orders WHERE UPPER(product_coupon_code) = ? OR UPPER(shipping_coupon_code) = ? LIMIT 1'
                );
                $refStmt->execute([$existingCode, $existingCode]);
                $isReferenced = (bool) $refStmt->fetchColumn();
                if (($usedCount > 0 || $isReferenced) && ($code !== $existingCode || $scope !== $existingScope)) {
                    if ($startedTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    return [
                        'ok' => false,
                        'message' => 'Không thể đổi mã hoặc phạm vi của voucher đã từng được sử dụng trên đơn hàng. Vui lòng tạo mã ưu đãi mới thay thế.',
                    ];
                }

                if ($code !== $existingCode) {
                    $histStmt = $this->db->prepare(
                        'SELECT 1 FROM orders WHERE UPPER(product_coupon_code) = ? OR UPPER(shipping_coupon_code) = ? LIMIT 1'
                    );
                    $histStmt->execute([$code, $code]);
                    if ($histStmt->fetchColumn()) {
                        if ($startedTx && $this->db->inTransaction()) {
                            $this->db->rollBack();
                        }
                        return [
                            'ok' => false,
                            'message' => "Mã voucher {$code} đã từng xuất hiện trong lịch sử đơn hàng và không thể tái sử dụng để tránh nhầm lẫn khi hoàn lượt.",
                        ];
                    }
                }

                if ($limit < $usedCount) {
                    if ($startedTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    return ['ok' => false, 'message' => "Giới hạn lượt dùng không thể nhỏ hơn số lượt đã sử dụng ({$usedCount})."];
                }

                $this->db->prepare(
                    'UPDATE coupons SET code = ?, discount_scope = ?, discount_type = ?, discount_value = ?, min_subtotal = ?, usage_limit = ?, is_active = ?, expired_at = ?, description = ? WHERE id = ?'
                )->execute([$code, $scope, $type, $val, $minSub, $limit, $isActive, $expiredAt, $desc, $id]);
            } else {
                $dupStmt = $this->db->prepare('SELECT id FROM coupons WHERE code = ? LIMIT 1' . $this->forUpdateSuffix());
                $dupStmt->execute([$code]);
                if ($dupStmt->fetch()) {
                    if ($startedTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    return ['ok' => false, 'message' => "Mã voucher {$code} đã tồn tại trên hệ thống."];
                }

                $histStmt = $this->db->prepare(
                    'SELECT 1 FROM orders WHERE UPPER(product_coupon_code) = ? OR UPPER(shipping_coupon_code) = ? LIMIT 1'
                );
                $histStmt->execute([$code, $code]);
                if ($histStmt->fetchColumn()) {
                    if ($startedTx && $this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    return [
                        'ok' => false,
                        'message' => "Mã voucher {$code} đã từng xuất hiện trong lịch sử đơn hàng và không thể tạo mới lại để tránh nhầm lẫn khi hoàn lượt.",
                    ];
                }

                $this->db->prepare(
                    'INSERT INTO coupons (code, discount_scope, discount_type, discount_value, min_subtotal, usage_limit, is_active, expired_at, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$code, $scope, $type, $val, $minSub, $limit, $isActive, $expiredAt, $desc]);
            }

            if ($startedTx) {
                $this->db->commit();
            }
            return ['ok' => true, 'message' => "Đã lưu mã ưu đãi {$code} thành công!"];
        } catch (PDOException $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                return ['ok' => false, 'message' => "Mã voucher {$code} đã tồn tại trên hệ thống."];
            }
            error_log('ContentModel::saveCoupon failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể lưu mã ưu đãi lúc này. Vui lòng thử lại sau.'];
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ContentModel::saveCoupon failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể lưu mã ưu đãi lúc này. Vui lòng thử lại sau.'];
        }
    }

    public function toggleCoupon(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function getAllReviews(): array
    {
        return $this->db->query(
            'SELECT r.*, p.name AS product_name FROM product_reviews r INNER JOIN products p ON p.id = r.product_id ORDER BY r.id DESC'
        )->fetchAll();
    }

    public function setReviewStatus(int $id, string $status): bool
    {
        if ($id <= 0 || !in_array($status, ['hidden', 'approved'], true)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $sel = $this->db->prepare('SELECT product_id FROM product_reviews WHERE id = ? LIMIT 1');
            $sel->execute([$id]);
            $productId = $sel->fetchColumn();
            if ($productId === false) {
                $this->db->rollBack();
                return false;
            }
            // Khóa dòng sản phẩm cha trước để tuần tự hóa tính lại rating_avg khi có nhiều phiên duyệt đồng thời trên InnoDB.
            $lockProd = $this->db->prepare('SELECT id FROM products WHERE id = ?' . $this->forUpdateSuffix());
            $lockProd->execute([(int) $productId]);

            $this->db->prepare('UPDATE product_reviews SET status = ? WHERE id = ?')->execute([$status, $id]);

            $avgStmt = $this->db->prepare("SELECT AVG(rating) AS avg_r FROM product_reviews WHERE product_id = ? AND status = 'approved'" . $this->forUpdateSuffix());
            $avgStmt->execute([(int) $productId]);
            $avg = $avgStmt->fetchColumn();
            $nextRating = ($avg !== false && $avg !== null) ? round((float) $avg, 2) : 0;
            $this->db->prepare('UPDATE products SET rating_avg = ? WHERE id = ?')->execute([$nextRating, (int) $productId]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ContentModel::setReviewStatus failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return false;
        }
    }

    public function getDashboardStats(string $range = 'all', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $whereOrder = '1=1';
        $params = [];
        $previous = null;
        $today = new DateTimeImmutable('today');
        $days = ['today' => 1, '7d' => 7, '30d' => 30][$range] ?? null;
        if ($days !== null || ($range === 'custom' && $dateFrom && $dateTo)) {
            $start = $days !== null ? $today->modify('-' . ($days - 1) . ' days') : new DateTimeImmutable($dateFrom);
            $end = ($days !== null ? $today : new DateTimeImmutable($dateTo))->modify('+1 day');
            $days = (int) $start->diff($end)->days;
            $whereOrder = 'o.created_at >= ? AND o.created_at < ?';
            $params = [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
            $previous = [$start->modify("-{$days} days")->format('Y-m-d H:i:s'), $params[0]];
        }
        $excludeSandboxProvider = " AND (o.ewallet_provider IS NULL OR UPPER(o.ewallet_provider) NOT IN ('VNPAY_SANDBOX', 'VNPAY_LOCAL_SANDBOX'))";
        $excludeSandboxTx = $this->tableExists('payment_transactions')
            ? " AND NOT EXISTS (SELECT 1 FROM payment_transactions pt WHERE pt.order_id = o.id AND pt.gateway IN ('vnpay_sandbox', 'vnpay_sandbox_ipn', 'vnpay_local_sandbox', 'simulation_fallback'))"
            : '';
        $paid = "o.status <> 'cancelled' AND o.payment_status = 'paid'{$excludeSandboxProvider}{$excludeSandboxTx}";
        $orderSql =
            "SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_orders,
                COALESCE(SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END), 0) AS preparing_orders,
                COALESCE(SUM(CASE WHEN {$paid} THEN 1 ELSE 0 END), 0) AS paid_orders_count,
                COALESCE(SUM(CASE WHEN {$paid} THEN total_amount ELSE 0 END), 0) AS paid_revenue
             FROM orders o WHERE {$whereOrder}";
        $ordStmt = $this->db->prepare($orderSql);
        $ordStmt->execute($params);
        $ordStats = $ordStmt->fetch() ?: [];
        $previousStats = null;
        if ($previous !== null) {
            $ordStmt->execute($previous);
            $row = $ordStmt->fetch();
            $previousStats = ['paid_revenue' => (int) $row['paid_revenue'], 'total_orders' => (int) $row['total_orders']];
        }

        $curStats = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM products WHERE is_hidden = 0) AS active_products,
                (SELECT COUNT(*) FROM product_variants WHERE stock_qty BETWEEN 1 AND 10) AS low_stock_variants,
                (SELECT COUNT(*) FROM recipes WHERE is_published = 1) AS total_recipes,
                (SELECT COUNT(*) FROM users WHERE role = 'customer') AS total_customers,
                (SELECT COUNT(*) FROM contacts WHERE status = 'new') AS new_contacts,
                (SELECT COUNT(*) FROM order_cancel_requests WHERE status = 'pending') AS pending_cancel_requests"
        )->fetch() ?: [];

        $sStmt = $this->db->prepare(
            "SELECT DATE(o.created_at) AS day_key, SUM(CASE WHEN {$paid} THEN total_amount ELSE 0 END) AS revenue,
                    COUNT(*) AS orders_count
             FROM orders o WHERE {$whereOrder} GROUP BY DATE(o.created_at) ORDER BY day_key"
        );
        $sStmt->execute($params);
        $revenueSeries = $sStmt->fetchAll();

        $recentStmt = $this->db->prepare(
            "SELECT id, order_code, customer_name, customer_phone, total_amount, payment_method, payment_status, status, created_at
             FROM orders o
             WHERE {$whereOrder}
             ORDER BY id DESC LIMIT 8"
        );
        $recentStmt->execute($params);
        $recentOrders = $recentStmt->fetchAll();

        $statusStmt = $this->db->prepare("SELECT o.status, COUNT(*) FROM orders o WHERE {$whereOrder} GROUP BY o.status");
        $statusStmt->execute($params);
        $statuses = array_replace(array_fill_keys(['pending', 'preparing', 'shipping', 'completed', 'cancelled'], 0),
            array_map('intval', $statusStmt->fetchAll(PDO::FETCH_KEY_PAIR)));

        $stockStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(CASE WHEN o.status = 'preparing' THEN i.quantity ELSE 0 END), 0) AS awaiting,
                    COALESCE(SUM(CASE WHEN {$paid} THEN i.quantity ELSE 0 END), 0) AS sold
             FROM order_items i JOIN orders o ON o.id = i.order_id WHERE {$whereOrder}"
        );
        $stockStmt->execute($params);
        $quantities = $stockStmt->fetch();

        $topStmt = $this->db->prepare(
            "SELECT COALESCE(p.name, i.product_name) AS label, SUM(i.quantity) AS quantity
             FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id
             WHERE ({$whereOrder}) AND {$paid}
             GROUP BY i.product_id, COALESCE(p.name, i.product_name) ORDER BY quantity DESC, label LIMIT 5"
        );
        $topStmt->execute($params);
        $categoryStmt = $this->db->prepare(
            "SELECT COALESCE(c.name, 'Không rõ danh mục') AS label, SUM(i.line_total) AS revenue
             FROM order_items i JOIN orders o ON o.id = i.order_id
             LEFT JOIN products p ON p.id = i.product_id LEFT JOIN categories c ON c.id = p.category_id
             WHERE ({$whereOrder}) AND {$paid}
             GROUP BY c.id, c.name ORDER BY revenue DESC, label"
        );
        $categoryStmt->execute($params);
        $paidOrders = (int) ($ordStats['paid_orders_count'] ?? 0);

        return [
            'range' => $range,
            'total_orders' => (int) ($ordStats['total_orders'] ?? 0),
            'pending_orders' => (int) ($ordStats['pending_orders'] ?? 0),
            'preparing_orders' => (int) ($ordStats['preparing_orders'] ?? 0),
            'paid_orders_count' => $paidOrders,
            'paid_revenue' => (int) ($ordStats['paid_revenue'] ?? 0),
            'total_revenue' => (int) ($ordStats['paid_revenue'] ?? 0),
            'active_products' => (int) ($curStats['active_products'] ?? 0),
            'low_stock_variants' => (int) ($curStats['low_stock_variants'] ?? 0),
            'total_recipes' => (int) ($curStats['total_recipes'] ?? 0),
            'total_customers' => (int) ($curStats['total_customers'] ?? 0),
            'total_users' => (int) ($curStats['total_customers'] ?? 0),
            'new_contacts' => (int) ($curStats['new_contacts'] ?? 0),
            'pending_cancel_requests' => (int) ($curStats['pending_cancel_requests'] ?? 0),
            'revenue_series' => $revenueSeries,
            'recent_orders' => $recentOrders,
            'status_counts' => $statuses,
            'awaiting_dispatch_qty' => (int) $quantities['awaiting'],
            'sold_qty' => (int) $quantities['sold'],
            'average_paid_order' => $paidOrders ? (int) round((int) $ordStats['paid_revenue'] / $paidOrders) : 0,
            'top_products' => $topStmt->fetchAll(),
            'category_revenue' => $categoryStmt->fetchAll(),
            'previous_period' => $previousStats,
        ];
    }

    public function ensureSiteSettingsTable(): void
    {
        if ($this->isMysql()) {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS site_settings (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    setting_key VARCHAR(100) NOT NULL UNIQUE,
                    setting_value TEXT NULL,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            return;
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS site_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                setting_key TEXT NOT NULL UNIQUE,
                setting_value TEXT NULL,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    public function getChatbotSettings(): array
    {
        $defaultHfModel = trim((string) (class_exists('Env') ? Env::get('HF_MODEL', 'Qwen/Qwen2.5-7B-Instruct:fastest') : 'Qwen/Qwen2.5-7B-Instruct:fastest'));
        $defaultGeminiModel = trim((string) (class_exists('Env') ? Env::get('GEMINI_MODEL', 'gemini-3.5-flash-lite') : 'gemini-3.5-flash-lite'));
        $defaults = [
            'enabled' => true,
            'provider' => 'auto',
            'fallback_to_gemini' => true,
            'hf_model' => $defaultHfModel !== '' ? $defaultHfModel : 'Qwen/Qwen2.5-7B-Instruct:fastest',
            'gemini_model' => $defaultGeminiModel !== '' ? $defaultGeminiModel : 'gemini-3.5-flash-lite',
            'system_note' => '',
            'updated_at' => null,
        ];

        try {
            if (!$this->tableExists('site_settings')) {
                return $defaults;
            }
            $rows = $this->db->query(
                "SELECT setting_key, setting_value, updated_at FROM site_settings WHERE setting_key LIKE 'chatbot_%'"
            )->fetchAll();
            if (!$rows) {
                return $defaults;
            }
            $map = [];
            $latestUpdated = null;
            foreach ($rows as $row) {
                $k = (string) ($row['setting_key'] ?? '');
                $map[$k] = (string) ($row['setting_value'] ?? '');
                if (!empty($row['updated_at'])) {
                    $latestUpdated = (string) $row['updated_at'];
                }
            }
            $provider = strtolower(trim((string) ($map['chatbot_provider'] ?? 'auto')));
            if (!in_array($provider, ['auto', 'huggingface', 'gemini', 'local'], true)) {
                $provider = 'auto';
            }
            $hfModel = trim((string) ($map['chatbot_hf_model'] ?? ''));
            $geminiModel = trim((string) ($map['chatbot_gemini_model'] ?? ''));
            return [
                'enabled' => !isset($map['chatbot_enabled']) || $map['chatbot_enabled'] === '1',
                'provider' => $provider,
                'fallback_to_gemini' => !isset($map['chatbot_fallback_to_gemini']) || $map['chatbot_fallback_to_gemini'] === '1',
                'hf_model' => $hfModel !== '' ? $hfModel : $defaults['hf_model'],
                'gemini_model' => $geminiModel !== '' ? $geminiModel : $defaults['gemini_model'],
                'system_note' => trim((string) ($map['chatbot_system_note'] ?? '')),
                'updated_at' => $latestUpdated,
            ];
        } catch (Throwable) {
            return $defaults;
        }
    }

    public function saveChatbotSettings(array $input): array
    {
        $this->ensureSiteSettingsTable();
        $enabled = Model::parseBoolFlag($input['enabled'] ?? false, false);
        $provider = strtolower(trim((string) ($input['provider'] ?? 'auto')));
        if (!in_array($provider, ['auto', 'huggingface', 'gemini', 'local'], true)) {
            $provider = 'auto';
        }
        $fallbackToGemini = Model::parseBoolFlag($input['fallback_to_gemini'] ?? true, true);

        $hfModel = trim((string) ($input['hf_model'] ?? ''));
        if ($hfModel === '') {
            $hfModel = (string) (class_exists('Env') ? Env::get('HF_MODEL', 'Qwen/Qwen2.5-7B-Instruct:fastest') : 'Qwen/Qwen2.5-7B-Instruct:fastest');
        }
        $geminiModel = trim((string) ($input['gemini_model'] ?? ''));
        if ($geminiModel === '') {
            $geminiModel = (string) (class_exists('Env') ? Env::get('GEMINI_MODEL', 'gemini-3.5-flash-lite') : 'gemini-3.5-flash-lite');
        }
        $systemNote = mb_substr(trim((string) ($input['system_note'] ?? '')), 0, 500, 'UTF-8');

        $pairs = [
            'chatbot_enabled' => $enabled ? '1' : '0',
            'chatbot_provider' => $provider,
            'chatbot_fallback_to_gemini' => $fallbackToGemini ? '1' : '0',
            'chatbot_hf_model' => mb_substr($hfModel, 0, 120, 'UTF-8'),
            'chatbot_gemini_model' => mb_substr($geminiModel, 0, 120, 'UTF-8'),
            'chatbot_system_note' => $systemNote,
        ];

        $sql = $this->isMysql()
            ? 'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP'
            : 'INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = CURRENT_TIMESTAMP';
        $stmt = $this->db->prepare($sql);
        $this->db->beginTransaction();
        try {
            foreach ($pairs as $k => $v) {
                $stmt->execute([$k, $v]);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        return $this->getChatbotSettings();
    }
}
