<?php
// Run with the local site's PHP configuration. Database fixtures are rolled back.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('WP_ADMIN', true);
define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
require dirname(__DIR__, 4) . '/wp-load.php';

function check_nail_catalog($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: $message\n";
}

global $wpdb, $wp_query;
foreach (array($wpdb->posts, $wpdb->postmeta, $wpdb->options) as $table) {
    $engine = $wpdb->get_var($wpdb->prepare(
        'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table
    ));
    if ($engine !== 'InnoDB') {
        throw new RuntimeException('Transactional tables are required for this test.');
    }
}
if (wp_using_ext_object_cache()) {
    throw new RuntimeException('Run against a local site without persistent object caching.');
}

$original_query = $wp_query;
$wpdb->query('START TRANSACTION');
try {
    $page_id = wp_insert_post(array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => 'Catalog test ' . bin2hex(random_bytes(5)),
    ));
    update_post_meta($page_id, '_wp_page_template', 'page-nail-catalog.php');
    $groups = acf_get_field_groups(array('post_id' => $page_id));
    check_nail_catalog(in_array('group_nail_catalog', array_column($groups, 'key'), true), 'Editor fields appear for the catalog template');
    $other_id = wp_insert_post(array('post_type' => 'page', 'post_title' => 'Unrelated page'));
    $groups = acf_get_field_groups(array('post_id' => $other_id));
    check_nail_catalog(!in_array('group_nail_catalog', array_column($groups, 'key'), true), 'Unrelated pages do not show catalog fields');
    $slug_page = get_page_by_path('nail-catalog');
    if ($slug_page) {
        $groups = acf_get_field_groups(array('post_id' => $slug_page->ID));
        check_nail_catalog(in_array('group_nail_catalog', array_column($groups, 'key'), true), 'Existing nail-catalog page has the editor fields');
    }

    $defaults = fascina_get_nail_catalog_cards($page_id);
    check_nail_catalog(count($defaults) === 3 && $defaults['hand']['image_id'] === 0, 'Unsaved pages retain three cards and standard images');
    check_nail_catalog(strpos($defaults['hand']['title'], '30') === false && strpos($defaults['foot']['title'], '30') === false, 'Default titles do not limit the number of designs');

    $image_id = wp_insert_attachment(array(
        'post_title' => 'Catalog image fixture',
        'post_mime_type' => 'image/png',
        'post_status' => 'inherit',
    ));
    update_post_meta($image_id, '_wp_attached_file', 'catalog-test.png');
    update_post_meta($image_id, '_wp_attachment_image_alt', 'Chosen image alt');
    update_post_meta($image_id, '_wp_attachment_metadata', array('width' => 640, 'height' => 480, 'file' => 'catalog-test.png'));
    $values = array();
    foreach (array('hand', 'foot', 'guest') as $category) {
        $prefix = 'field_nail_catalog_' . $category . '_';
        $values[$prefix . 'title'] = $category . ' <b>Custom title</b>';
        $values[$prefix . 'description'] = "First line\nSecond line & more";
        $values[$prefix . 'image'] = $image_id;
    }
    acf_save_post($page_id, $values);
    $cards = fascina_get_nail_catalog_cards($page_id);
    foreach ($cards as $category => $card) {
        check_nail_catalog($card['title'] === $values['field_nail_catalog_' . $category . '_title'], "$category title survives ACF save and reload");
        $expected_description = $values['field_nail_catalog_' . $category . '_description'];
        if (!acf_allow_unfiltered_html()) {
            $expected_description = wp_kses_post($expected_description);
        }
        check_nail_catalog($card['description'] === $expected_description, "$category description survives ACF save and reload: " . var_export($card['description'], true));
        check_nail_catalog($card['image_id'] === $image_id, "$category image survives ACF save and reload");
    }

    // Also verify output escaping for raw metadata written outside the ACF form.
    update_post_meta($page_id, 'nail_catalog_hand_description', "First line\nSecond line <script>alert(1)</script>");
    $wp_query = new WP_Query(array('page_id' => $page_id));
    ob_start();
    include get_template_directory() . '/page-nail-catalog.php';
    $html = ob_get_clean();
    check_nail_catalog(strpos($html, '&lt;b&gt;Custom title&lt;/b&gt;') !== false, 'Custom titles are safely escaped');
    check_nail_catalog(strpos($html, '<script>alert(1)</script>') === false && strpos($html, '&lt;script&gt;') !== false, 'Descriptions cannot inject script markup');
    check_nail_catalog(strpos($html, "First line<br />\nSecond line") !== false, 'Description line breaks are displayed');
    check_nail_catalog(substr_count($html, 'catalog-test.png') >= 3 && strpos($html, 'Chosen image alt') !== false, 'Selected media images and their alt text reach the template');
    foreach ($defaults as $card) {
        check_nail_catalog(strpos($html, esc_url(home_url($card['path']))) !== false, 'Category destination is preserved: ' . $card['path']);
    }

    acf_save_post($page_id, array(
        'field_nail_catalog_hand_description' => '',
        'field_nail_catalog_hand_image' => '',
    ));
    $cards = fascina_get_nail_catalog_cards($page_id);
    check_nail_catalog($cards['hand']['description'] === '', 'An intentionally empty description stays empty');
    check_nail_catalog($cards['hand']['image_id'] === 0, 'Clearing an image restores the standard image');
    check_nail_catalog($cards['foot']['image_id'] === $image_id, 'Updating HAND leaves FOOT unchanged');
    update_post_meta($page_id, 'nail_catalog_hand_image', $other_id);
    $cards = fascina_get_nail_catalog_cards($page_id);
    check_nail_catalog($cards['hand']['image_id'] === 0, 'Invalid attachment references fall back to the standard image');
    // Simulate a deleted record without touching any files on disk.
    $wpdb->delete($wpdb->posts, array('ID' => $image_id), array('%d'));
    clean_post_cache($image_id);
    $cards = fascina_get_nail_catalog_cards($page_id);
    check_nail_catalog($cards['guest']['image_id'] === 0, 'Deleted attachments fall back to the standard image');
} finally {
    $wpdb->query('ROLLBACK');
    $wp_query = $original_query;
    wp_cache_flush();
}
