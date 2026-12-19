<?php
/**
 * ネイルカタログの表示内容と固定ページの編集フィールド。
 */

function fascina_nail_catalog_defaults() {
    return array(
        'hand' => array(
            'label' => 'HAND',
            'title' => '指先に、わたしらしい彩りを',
            'description' => 'シンプルで上品なデザインから、華やかなアートまで。気分や装いに合わせて、お気に入りを見つけて。',
            'path' => '/gallery_hand_design/list/',
            'image' => 'hand-default.png',
            'image_alt' => 'アイボリーに赤いチェック柄とハート、ゴールドのラインを合わせたハンドネイルチップ',
        ),
        'foot' => array(
            'label' => 'FOOT',
            'title' => '足元にも、ときめくネイルを',
            'description' => 'さりげない彩りも、思いきった華やかさも。足元を見るたびにうれしくなるデザインを。',
            'path' => '/gallery_foot_design/footsimple/',
            'image' => 'foot-default.png',
            'image_alt' => 'ライトレッドのマグネットネイルを施したフットデザイン',
        ),
        'guest' => array(
            'label' => 'GUEST',
            'title' => '次のネイルは、お客様の指先から',
            'description' => 'お客様のネイルをご紹介。実際の仕上がりや色合わせから、次に楽しみたいデザインのヒントを。',
            'path' => '/gallery_guest_nail/list/',
            'image' => 'guest-default.png',
            'image_alt' => 'ブラウンのマグネットネイルにラメとアニマル柄を合わせたお客様のハンドネイル',
        ),
    );
}

function fascina_get_nail_catalog_cards($post_id) {
    $cards = fascina_nail_catalog_defaults();
    foreach ($cards as $category => &$card) {
        $prefix = 'nail_catalog_' . $category . '_';
        foreach (array('title', 'description') as $name) {
            if (metadata_exists('post', $post_id, $prefix . $name)) {
                $value = get_post_meta($post_id, $prefix . $name, true);
                if (is_string($value) && ($name === 'description' || trim($value) !== '')) {
                    $card[$name] = $value;
                }
            }
        }
        $image_id = absint(get_post_meta($post_id, $prefix . 'image', true));
        $card['image_id'] = $image_id && wp_attachment_is_image($image_id) && wp_get_attachment_image_src($image_id, 'large')
            ? $image_id : 0;
    }
    unset($card);
    return $cards;
}

function fascina_register_nail_catalog_fields() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    $fields = array();
    $labels = array('hand' => 'ハンド', 'foot' => 'フット', 'guest' => 'お客様のネイル');
    foreach (fascina_nail_catalog_defaults() as $category => $card) {
        $prefix = 'nail_catalog_' . $category . '_';
        $fields[] = array(
            'key' => 'field_' . $prefix . 'tab',
            'label' => $card['label'] . '（' . $labels[$category] . '）',
            'type' => 'tab',
            'placement' => 'top',
        );
        $fields[] = array(
            'key' => 'field_' . $prefix . 'title',
            'name' => $prefix . 'title',
            'label' => 'タイトル',
            'type' => 'text',
            'required' => 1,
            'default_value' => $card['title'],
        );
        $fields[] = array(
            'key' => 'field_' . $prefix . 'description',
            'name' => $prefix . 'description',
            'label' => '説明文',
            'type' => 'textarea',
            'rows' => 3,
            'new_lines' => '',
            'default_value' => $card['description'],
            'instructions' => '改行も反映されます。空欄で保存すると説明文を非表示にします。',
        );
        $fields[] = array(
            'key' => 'field_' . $prefix . 'image',
            'name' => $prefix . 'image',
            'label' => '画像',
            'type' => 'image',
            'return_format' => 'id',
            'preview_size' => 'medium',
            'library' => 'all',
            'instructions' => 'メディアライブラリから選択、またはアップロードしてください。横4：縦3（640×480px以上）がおすすめです。未選択・選択解除の場合は標準画像を表示します。',
        );
    }

    $location = array(array(array(
        'param' => 'page_template',
        'operator' => '==',
        'value' => 'page-nail-catalog.php',
    )));
    // スラッグによる自動テンプレート選択でも編集欄を表示する。
    $catalog_page = get_page_by_path('nail-catalog');
    if ($catalog_page) {
        $location[] = array(array(
            'param' => 'page',
            'operator' => '==',
            'value' => (string) $catalog_page->ID,
        ));
    }

    acf_add_local_field_group(array(
        'key' => 'group_nail_catalog',
        'title' => 'ネイルカタログ：3つのカテゴリー',
        'fields' => $fields,
        'location' => $location,
        'position' => 'normal',
        'style' => 'default',
        'menu_order' => 0,
        'active' => true,
    ));
}
add_action('acf/init', 'fascina_register_nail_catalog_fields');
