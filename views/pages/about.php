<?php
declare(strict_types=1);
?>
<main class="about-page">
  <div class="about-breadcrumb-wrap">
    <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
      <ul class="breadcrumb__list">
        <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
        <li class="breadcrumb__separator">/</li>
        <li class="breadcrumb__item active">Về chúng tôi</li>
      </ul>
    </nav>
  </div>

  <section id="about-difference" class="about-section about-difference" aria-labelledby="about-difference-title">
    <div class="about-difference__visual">
      <img src="<?= App::e(App::asset('images/banner-about.png')) ?>" alt="BakeMate – Người bạn đồng hành cùng đam mê làm bánh" loading="lazy">
    </div>
    <div class="about-difference__content">
      <span class="about-eyebrow">Về chúng tôi · Thương hiệu BakeMate</span>
      <h1 id="about-difference-title" class="about-story__title">BakeMate – Người bạn đồng hành làm bánh tại nhà</h1>
      <p style="font-size:15.5px;line-height:1.75;color:#4a2d1b;margin-top:12px;">
        Thương hiệu BakeMate là người bạn đồng hành cùng những ai yêu thích làm bánh, mang đến giải pháp tiện lợi từ khám phá công thức, lựa chọn nguyên liệu và dụng cụ đến tự động quy đổi định lượng theo khẩu phần, giúp hành trình làm bánh trở nên đơn giản, tiết kiệm thời gian và trọn vẹn niềm vui sáng tạo.
      </p>
    </div>
  </section>

  <div class="about-story-vision-band">
    <section class="about-section about-feature-row about-feature-row--story" aria-labelledby="about-story-title">
      <figure class="about-feature-row__visual about-feature-row__visual--story">
        <img
          src="<?= App::e(App::asset('images/about-story.jpg')) ?>"
          alt="Đôi tay nhào bột bánh trên bàn bếp phủ bột mì"
          loading="lazy"
        >
      </figure>

      <div class="about-feature-row__content">
        <span class="about-eyebrow">Câu chuyện thương hiệu</span>
        <h2 id="about-story-title" class="about-feature-row__title">BakeMate – Làm bánh dễ dàng, niềm vui trọn vẹn</h2>
        <p>
          BakeMate ra đời từ mong muốn giúp hành trình làm bánh trở nên đơn giản và thuận tiện hơn cho tất cả mọi người. Chúng tôi nhận thấy rằng việc tìm kiếm công thức, lựa chọn nguyên liệu và chuẩn bị dụng cụ đôi khi khiến người yêu làm bánh mất nhiều thời gian, đặc biệt là những người mới bắt đầu.
        </p>
        <p>
          Vì vậy, BakeMate được xây dựng như một người bạn đồng hành, kết nối công thức làm bánh với nguyên liệu và dụng cụ cần thiết trên cùng một nền tảng. Với tính năng tự động quy đổi định lượng theo khẩu phần và thêm nguyên liệu vào giỏ hàng nhanh chóng, BakeMate giúp bạn tiết kiệm thời gian chuẩn bị để tập trung vào niềm vui sáng tạo trong căn bếp.
        </p>
      </div>
    </section>

    <section class="about-section about-feature-row about-feature-row--vision" aria-labelledby="about-vision-title">
      <div class="about-feature-row__content">
        <span class="about-eyebrow">Tầm nhìn</span>
        <h2 id="about-vision-title" class="about-feature-row__title">Trở thành người bạn đồng hành đáng tin cậy của cộng đồng yêu làm bánh.</h2>
        <p>
          BakeMate hướng đến việc xây dựng một nền tảng mua sắm và khám phá công thức làm bánh tiện lợi, thân thiện và dễ sử dụng. Chúng tôi mong muốn mọi người, dù mới bắt đầu hay đã có kinh nghiệm, đều có thể tự tin làm ra những chiếc bánh yêu thích, biến mỗi trải nghiệm trong căn bếp thành một hành trình sáng tạo đầy cảm hứng.
        </p>
      </div>

      <figure class="about-feature-row__visual about-feature-row__visual--vision">
        <img
          src="<?= App::e(App::asset('images/about-vision.jpg')) ?>"
          alt="Người làm bánh đang đổ bột vào tô trộn bên cạnh cân bếp"
          loading="lazy"
        >
      </figure>
    </section>
  </div>

  <!-- Sứ mệnh – Tầm nhìn – Giá trị cốt lõi -->
  <section class="about-section about-pillars-section" aria-labelledby="about-pillars-title">
    <div class="about-section-head">
      <span class="about-eyebrow">Nền tảng thương hiệu</span>
      <h2 id="about-pillars-title" class="about-feature-row__title">Sứ mệnh – Tầm nhìn – Giá trị cốt lõi</h2>
    </div>
    <div class="about-pillars-grid">
      <article class="about-pillar-card">
        <span class="about-pillar-card__num">01</span>
        <h3>Sứ mệnh</h3>
        <p>Đơn giản hóa khâu chuẩn bị nguyên liệu và dụng cụ để bất kỳ ai cũng có thể bắt đầu làm bánh tại nhà một cách tự tin, tiết kiệm và ít lãng phí.</p>
      </article>
      <article class="about-pillar-card">
        <span class="about-pillar-card__num">02</span>
        <h3>Tầm nhìn</h3>
        <p>Trở thành nền tảng mua sắm nguyên liệu kết hợp thư viện công thức tương tác đáng tin cậy hàng đầu của cộng đồng yêu làm bánh Việt Nam.</p>
      </article>
      <article class="about-pillar-card">
        <span class="about-pillar-card__num">03</span>
        <h3>Giá trị cốt lõi</h3>
        <p>Nguyên liệu rõ nguồn gốc – quy cách chia nhỏ hợp lý – công thức dễ hiểu – trải nghiệm Recipe-to-Cart minh bạch trong từng định lượng.</p>
      </article>
    </div>
  </section>

  <!-- Điểm khác biệt & Đối tượng phục vụ -->
  <section class="about-section about-diff-audience" aria-labelledby="about-diff-heading">
    <div class="about-diff-panel">
      <span class="about-eyebrow">Điểm khác biệt của BakeMate</span>
      <h2 id="about-diff-heading" class="about-feature-row__title">Vì sao người yêu bánh chọn BakeMate?</h2>
      <ul class="about-check-list">
        <li>
          <span class="about-check-icon" aria-hidden="true">&#10003;</span>
          <div>
            <strong>Quy đổi khẩu phần thông minh (Recipe-to-Cart)</strong>
            <p>Tự động tính lượng gram/ml theo số khẩu phần và đề xuất đúng số gói nguyên liệu cần mua, hạn chế tối đa dư thừa.</p>
          </div>
        </li>
        <li>
          <span class="about-check-icon" aria-hidden="true">&#10003;</span>
          <div>
            <strong>Đóng gói linh hoạt &amp; Bảo quản chuẩn nhiệt độ</strong>
            <p>Có nhiều quy cách từ túi dùng thử 100g–300g đến gói lớn, cùng quy trình bảo quản lạnh an toàn cho bơ, kem và trứng tươi.</p>
          </div>
        </li>
        <li>
          <span class="about-check-icon" aria-hidden="true">&#10003;</span>
          <div>
            <strong>Đồng hành trọn vẹn từ công thức đến thành phẩm</strong>
            <p>Từ bài viết chia sẻ kinh nghiệm, checklist nguyên liệu sẵn có ở bếp đến đồng hồ hẹn giờ nướng bánh ngay trên website.</p>
          </div>
        </li>
      </ul>
    </div>

    <div class="about-audience-panel">
      <span class="about-eyebrow">Chúng mình phục vụ ai?</span>
      <h2 class="about-feature-row__title">Dành cho mọi căn bếp yêu vị ngọt</h2>
      <div class="about-audience-list">
        <div class="about-audience-item">
          <strong>Người mới bắt đầu làm bánh</strong>
          <p>Cần công thức rõ ràng từng bước, dễ chọn đúng loại bột và mua vừa đủ nguyên liệu cho mẻ bánh đầu tiên.</p>
        </div>
        <div class="about-audience-item">
          <strong>Gia đình &amp; Người yêu bánh cuối tuần</strong>
          <p>Muốn tiết kiệm thời gian tìm mua nhiều nơi, đảm bảo nguyên liệu tươi mới, rõ hạn sử dụng và an toàn cho cả nhà.</p>
        </div>
        <div class="about-audience-item">
          <strong>Tiệm bánh nhỏ &amp; Người làm bánh handmade</strong>
          <p>Cần nguồn nguyên liệu đồng đều, dễ theo dõi tồn kho, đơn hàng và linh hoạt chọn quy cách đóng gói lớn hơn.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="about-cta" aria-labelledby="about-cta-title">
    <div class="about-cta__inner">
      <span class="about-eyebrow">Bắt đầu hành trình làm bánh</span>
      <h2 id="about-cta-title">Bạn muốn làm món bánh nào tiếp theo?</h2>
      <p>Khám phá bộ công thức chuẩn vị hoặc lựa chọn ngay nguyên liệu vừa đủ cho mẻ bánh hôm nay.</p>
      <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:12px;">
        <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--primary">Khám phá công thức</a>
        <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--outline">Xem tất cả sản phẩm</a>
      </div>
    </div>
  </section>
</main>
