<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class HomeController extends Controller
{
    public function index(): void
    {
        $productModel = $this->model('ProductModel');
        $recipeModel = $this->model('RecipeModel');
        $contentModel = $this->model('ContentModel');
        $user = Rbac::currentUser();

        $featured = $productModel->getFeaturedProducts(4);
        $bestsellers = $productModel->getBestsellingProducts(4);
        $rawRecipes = $recipeModel->getAllRecipes();
        $flipbookRecipes = [];
        foreach ($rawRecipes as $rec) {
            $detail = $recipeModel->getRecipeDetail((int) $rec['id']);
            if ($detail) {
                $flipbookRecipes[] = $detail;
            }
        }
        $posts = array_slice($contentModel->getBlogPosts(), 0, 3);
        $uid = $user ? (int) $user['id'] : null;
        $wishlistIds = $contentModel->getWishlistIds($uid);
        $favoriteRecipeIds = $recipeModel->getFavoriteRecipeIds($uid);

        $this->view('pages/home', [
            'pageTitle' => 'BakeMate - Làm bánh chuẩn vị, nguyên liệu chuẩn tay',
            'activeNav' => 'home',
            'featuredProducts' => $featured,
            'catalogHierarchy' => $productModel->getCategoryHierarchy(),
            'bestsellingProducts' => $bestsellers,
            'flipbookRecipes' => $flipbookRecipes,
            'latestPosts' => $posts,
            'wishlistIds' => $wishlistIds,
            'favoriteRecipeIds' => $favoriteRecipeIds,
        ]);
    }

    public function about(): void
    {
        $this->view('pages/about', [
            'pageTitle' => 'Về chúng tôi | BakeMate',
            'activeNav' => 'about',
        ]);
    }

    public function contact(): void
    {
        $this->view('pages/contact', [
            'pageTitle' => 'Liên hệ & Hỗ trợ | BakeMate',
            'activeNav' => 'contact',
        ]);
    }

    /**
     * Tách bài viết nổi bật (chỉ áp dụng ở trang 1 khi không lọc/tìm kiếm và có > 1 bài)
     * trước khi phân trang danh sách lưới (6 thẻ/trang) để tránh thiếu ô trên trang 1
     * và bảo đảm không trùng lặp hoặc bỏ sót bài viết.
     */
    public static function paginateBlogPosts(
        array $allPosts,
        string $category = 'all',
        string $q = '',
        int $requestedPage = 1,
        int $perPage = 6
    ): array {
        $perPage = max(1, $perPage);
        $totalPosts = count($allPosts);
        $isUnfiltered = ($category === '' || $category === 'all' || $category === 'Tất cả') && trim($q) === '';
        $hasFeatured = $isUnfiltered && $totalPosts > 1;

        $featuredCandidate = $hasFeatured ? $allPosts[0] : null;
        $gridPool = $hasFeatured ? array_slice($allPosts, 1) : array_values($allPosts);

        $totalGridPosts = count($gridPool);
        $totalPages = max(1, (int) ceil($totalGridPosts / $perPage));
        $currentPage = max(1, min($totalPages, $requestedPage));

        $featuredPost = ($currentPage === 1) ? $featuredCandidate : null;
        $gridPosts = array_slice($gridPool, ($currentPage - 1) * $perPage, $perPage);

        return [
            'featuredPost' => $featuredPost,
            'posts' => $gridPosts,
            'totalPosts' => $totalPosts,
            'totalGridPosts' => $totalGridPosts,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
        ];
    }

    public function blog(): void
    {
        $contentModel = $this->model('ContentModel');
        $category = trim((string) ($_GET['category'] ?? 'all'));
        $q = trim((string) ($_GET['q'] ?? ''));
        $sort = trim((string) ($_GET['sort'] ?? 'featured'));
        if (!in_array($sort, ['featured', 'newest', 'oldest'], true)) {
            $sort = 'featured';
        }
        $allPosts = $contentModel->getBlogPosts($category, $q, false, $sort);
        $paging = self::paginateBlogPosts($allPosts, $category, $q, (int) ($_GET['page'] ?? 1), 6);

        $this->view('pages/blog', [
            'pageTitle' => 'Blog & Kiến thức làm bánh | BakeMate',
            'activeNav' => 'blog',
            'featuredPost' => $paging['featuredPost'],
            'posts' => $paging['posts'],
            'totalPosts' => $paging['totalPosts'],
            'currentPage' => $paging['currentPage'],
            'totalPages' => $paging['totalPages'],
            'selectedCategory' => $category,
            'selectedSort' => $sort,
            'searchQuery' => $q,
        ]);
    }

    public function blogDetail(): void
    {
        $contentModel = $this->model('ContentModel');
        $recipeModel = $this->model('RecipeModel');
        $idOrSlug = trim((string) ($_GET['id'] ?? $_GET['slug'] ?? ''));
        $post = $idOrSlug !== '' ? $contentModel->getBlogPost($idOrSlug) : null;
        $isAdmin = Rbac::currentRole() === 'admin';
        if ($post && empty($post['is_published']) && !$isAdmin) {
            $post = null;
        }
        $relatedRecipe = ($post && !empty($post['recipe_slug']))
            ? $recipeModel->getRecipeDetail((string) $post['recipe_slug'])
            : null;
        if ($relatedRecipe && empty($relatedRecipe['is_published']) && !$isAdmin) {
            $relatedRecipe = null;
        }
        $allPosts = $contentModel->getBlogPosts();
        $relatedSlugs = is_array($post['content']['related_slugs'] ?? null)
            ? $post['content']['related_slugs']
            : [];
        $otherPosts = [];
        if (!empty($relatedSlugs)) {
            $bySlug = [];
            foreach ($allPosts as $p) {
                $bySlug[(string) $p['slug']] = $p;
            }
            foreach ($relatedSlugs as $rSlug) {
                if (isset($bySlug[$rSlug]) && (!$post || (int) $bySlug[$rSlug]['id'] !== (int) $post['id'])) {
                    $otherPosts[] = $bySlug[$rSlug];
                }
            }
        }
        if (count($otherPosts) < 3) {
            $seenIds = array_map(static fn(array $p): int => (int) $p['id'], $otherPosts);
            foreach ($allPosts as $p) {
                $pid = (int) $p['id'];
                if ($post && $pid === (int) $post['id']) {
                    continue;
                }
                if (in_array($pid, $seenIds, true)) {
                    continue;
                }
                $otherPosts[] = $p;
                $seenIds[] = $pid;
                if (count($otherPosts) >= 3) {
                    break;
                }
            }
        }
        $otherPosts = array_slice($otherPosts, 0, 3);

        $this->view('pages/blog-detail', [
            'pageTitle' => ($post ? $post['title'] : 'Bài viết không tồn tại') . ' | BakeMate',
            'activeNav' => 'blog',
            'post' => $post,
            'relatedRecipe' => $relatedRecipe,
            'otherPosts' => $otherPosts,
        ]);
    }

    public function ajaxSubmitContact(): void
    {
        $this->requirePostJson();
        if (Rbac::currentUser() === null) {
            $this->jsonResponse('error', 401, [], 'Bạn cần phải đăng nhập để gửi');
        }
        $in = $this->jsonInput();
        $contentModel = $this->model('ContentModel');

        if (!TurnstileService::verify((string) ($in['cf_turnstile_response'] ?? ''), null, $contentModel->getConnection())) {
            $this->jsonResponse('error', 400, [], 'Xác thực chống spam không thành công.');
        }

        $fullName = trim((string) ($in['full_name'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $phone = preg_replace('/[\s.-]/', '', trim((string) ($in['phone'] ?? ''))) ?? '';
        $topic = trim((string) ($in['topic'] ?? ''));
        $message = trim((string) ($in['message'] ?? ''));

        if (mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 120) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập họ tên từ 2 đến 120 ký tự.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse('error', 422, [], 'Địa chỉ email không hợp lệ.');
        }
        if ($phone !== '' && !preg_match('/^(0[35789])[0-9]{8}$/', $phone)) {
            $this->jsonResponse('error', 422, [], 'Số điện thoại Việt Nam phải gồm 10 chữ số.');
        }
        if ($topic === '' || mb_strlen($topic, 'UTF-8') > 100 || mb_strlen($message, 'UTF-8') < 10 || mb_strlen($message, 'UTF-8') > 2000) {
            $this->jsonResponse('error', 422, [], 'Vui lòng chọn chủ đề và nhập nội dung từ 10 đến 2.000 ký tự.');
        }

        $user = Rbac::currentUser();
        $id = $contentModel->saveContact([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'topic' => $topic,
            'message' => $message,
        ], $user ? (int) $user['id'] : null);

        $this->jsonResponse('success', 200, ['id' => $id], 'Cảm ơn bạn đã liên hệ! Đội ngũ BakeMate sẽ phản hồi trong vòng 24 giờ.');
    }

    public function notFound(): void
    {
        http_response_code(404);
        $this->view('pages/404', [
            'pageTitle' => 'Không tìm thấy trang | BakeMate',
            'activeNav' => '',
        ]);
    }
}
