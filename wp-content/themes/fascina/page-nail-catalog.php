<?php
/**
 * Template Name: ネイルカタログ
 * Template Post Type: page
 *
 * 既存ギャラリーの各一覧へ案内するカテゴリーページ。
 */

get_header();

$catalog_cards = fascina_get_nail_catalog_cards(get_queried_object_id());
?>

<main id="main-content" class="nail-catalog" aria-labelledby="nail-catalog-title">
    <div class="nail-catalog__inner">
        <div class="nail-catalog__heading">
            <p class="nail-catalog__eyebrow" lang="en">Nail Catalog</p>
            <h1 id="nail-catalog-title">ネイルデザインカタログ</h1>
            <p class="nail-catalog__intro">あなたの日常に、好きな彩りを。</p>
        </div>

        <div class="nail-catalog__cards">
            <?php foreach ($catalog_cards as $category => $card) : ?>
                <a class="nail-catalog-card nail-catalog-card--<?php echo esc_attr($category); ?>"
                   href="<?php echo esc_url(home_url($card['path'])); ?>"
                   aria-labelledby="catalog-<?php echo esc_attr($category); ?>-title">
                    <div class="nail-catalog-card__photos">
                        <?php if ($card['image_id']) : ?>
                            <?php echo wp_get_attachment_image($card['image_id'], 'large', false, array(
                                'class' => 'nail-catalog-card__image',
                                'loading' => 'eager',
                            )); ?>
                        <?php else : ?>
                        <img class="nail-catalog-card__image"
                             src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/nail-catalog/' . $card['image']); ?>"
                             alt="<?php echo esc_attr($card['image_alt']); ?>"
                             width="640" height="480"
                             loading="eager">
                        <?php endif; ?>
                    </div>
                    <div class="nail-catalog-card__body">
                        <span class="nail-catalog-card__label" lang="en"><?php echo esc_html($card['label']); ?></span>
                        <h2 id="catalog-<?php echo esc_attr($category); ?>-title"><?php echo esc_html($card['title']); ?></h2>
                        <?php if ($card['description'] !== '') : ?>
                            <p><?php echo nl2br(esc_html($card['description'])); ?></p>
                        <?php endif; ?>
                        <span class="nail-catalog-card__arrow" aria-hidden="true">&#8250;</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <p class="nail-catalog__note">気になるカテゴリーから、デザインをご覧ください。</p>
    </div>
</main>

<?php get_footer(); ?>
