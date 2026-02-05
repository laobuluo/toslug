<?php
/**
 * Plugin Name: ToSlug
 * Plugin URI: https://www.lezaiyun.com/939.html
 * Description: 自动生成随机或MD5-based的WordPress文章别名。公众号：<span style="color: red;">老蒋朋友圈</span>
* Version: 1.0.0
 * Author: 老蒋和他的小伙伴
 * Author URI: https://www.lezaiyun.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: toslug
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('TOSLUG_VERSION', '1.0.0');
define('TOSLUG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TOSLUG_PLUGIN_URL', plugin_dir_url(__FILE__));

// Activation Hook
register_activation_hook(__FILE__, 'toslug_activate');
function toslug_activate() {
    // Set default options - 默认启用插件但不重置现有别名
    $default_options = array(
        'enabled' => 1,
        'reset_existing' => 0,
        'slug_type' => 'random' // 'random' or 'md5'
    );
    add_option('toslug_options', $default_options);

    // Flush rewrite rules
    flush_rewrite_rules();
}

// Deactivation Hook
register_deactivation_hook(__FILE__, 'toslug_deactivate');
function toslug_deactivate() {
    // Cleanup if necessary
    flush_rewrite_rules();
}

// Uninstall Hook
register_uninstall_hook(__FILE__, 'toslug_uninstall');
function toslug_uninstall() {
    delete_option('toslug_options');
}

// Generate random slug
function toslug_generate_random_slug($length = 16) {
    $characters = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $slug = '';
    for ($i = 0; $i < $length; $i++) {
        $slug .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $slug;
}

// Generate MD5 slug
function toslug_generate_md5_slug() {
    return substr(md5(uniqid(rand(), true)), 0, 16);
}

// Generate new slug based on settings
function toslug_generate_new_slug() {
    $options = get_option('toslug_options', array());
    $slug_type = isset($options['slug_type']) ? $options['slug_type'] : 'random';
    
    if ($slug_type === 'md5') {
        return toslug_generate_md5_slug();
    }
    return toslug_generate_random_slug();
}

// Filter to modify post slug before saving
add_filter('wp_unique_post_slug', 'toslug_modify_slug', 10, 6);
function toslug_modify_slug($slug, $post_ID, $post_status, $post_type, $post_parent, $original_slug) {
    if ($post_type != 'post') {
        return $slug;
    }

    $options = get_option('toslug_options', array());
    
    // Check if plugin is enabled
    if (!isset($options['enabled']) || !$options['enabled']) {
        return $slug;
    }

    // 如果是新文章（没有原始slug）或者设置了重置现有slug
    if (empty($original_slug) || (isset($options['reset_existing']) && $options['reset_existing'])) {
        return toslug_generate_new_slug();
    }

    // 保持原有的slug不变
    return $original_slug;
}

// Hook into save_post to ensure slug is generated for new posts
add_action('save_post', 'toslug_save_post', 10, 3);
function toslug_save_post($post_id, $post, $update) {
    // If this is an autosave, don't do anything
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // If this isn't a 'post', don't do anything
    if ($post->post_type !== 'post') {
        return;
    }

    $options = get_option('toslug_options', array());
    
    // Check if plugin is enabled
    if (!isset($options['enabled']) || !$options['enabled']) {
        return;
    }

    // 只处理新文章或明确设置要重置的情况
    if (empty($post->post_name) || (isset($options['reset_existing']) && $options['reset_existing'])) {
        // Generate new slug
        $new_slug = toslug_generate_new_slug();

        // Update post slug
        wp_update_post(array(
            'ID' => $post_id,
            'post_name' => $new_slug
        ));
    }
}

// Add admin menu
add_action('admin_menu', 'toslug_add_admin_menu');
function toslug_add_admin_menu() {
    add_options_page(
        'ToSlug 设置',
        'ToSlug',
        'manage_options',
        'to-slug',
        'toslug_options_page'
    );
}

// Register settings
add_action('admin_init', 'toslug_settings_init');
function toslug_settings_init() {
    register_setting('toslug', 'toslug_options');

    add_settings_section(
        'toslug_section',
        __('ToSlug 设置', 'to-slug'),
        'toslug_section_callback',
        'to-slug'
    );

    add_settings_field(
        'toslug_enabled',
        __('启用插件', 'to-slug'),
        'toslug_enabled_render',
        'to-slug',
        'toslug_section'
    );

    add_settings_field(
        'toslug_reset_existing',
        __('重置文章别名', 'to-slug'),
        'toslug_reset_existing_render',
        'to-slug',
        'toslug_section'
    );

    add_settings_field(
        'toslug_slug_type',
        __('别名类型', 'to-slug'),
        'toslug_slug_type_render',
        'to-slug',
        'toslug_section'
    );
}

// Settings section callback
function toslug_section_callback() {
    echo __('配置插件生成文章别名。', 'to-slug');
}

// Render settings fields
function toslug_enabled_render() {
    $options = get_option('toslug_options', array());
    $enabled = isset($options['enabled']) ? $options['enabled'] : 0;
    ?>
    <input type='checkbox' name='toslug_options[enabled]' <?php checked($enabled, 1); ?> value='1'>
    <p class="description"><?php _e('启用自动生成文章别名', 'to-slug'); ?></p>
    <?php
}

function toslug_reset_existing_render() {
    $options = get_option('toslug_options', array());
    $reset_existing = isset($options['reset_existing']) ? $options['reset_existing'] : 0;
    ?>
    <input type='checkbox' name='toslug_options[reset_existing]' <?php checked($reset_existing, 1); ?> value='1'>
    <p class="description"><?php _e('更新文章时是否重新生成别名（如不勾选则保持原有别名不变）', 'to-slug'); ?></p>
    <?php
}

function toslug_slug_type_render() {
    $options = get_option('toslug_options', array());
    $slug_type = isset($options['slug_type']) ? $options['slug_type'] : 'random';
    ?>
    <select name='toslug_options[slug_type]'>
        <option value='random' <?php selected($slug_type, 'random'); ?>><?php _e('16位随机字符', 'to-slug'); ?></option>
        <option value='md5' <?php selected($slug_type, 'md5'); ?>><?php _e('16位MD5', 'to-slug'); ?></option>
    </select>
    <p class="description"><?php _e('选择生成别名的类型', 'to-slug'); ?></p>
    <?php
}

// Options page
function toslug_options_page() {
    ?>
    <div class="wrap">
        <h2><?php _e('ToSlug 自动生成文章别名', 'to-slug'); ?></h2>
        <p>自动别名插件设置。<a href="https://www.lezaiyun.com/939.html" target="_blank">插件介绍</a>（关注公众号：<span style="color: red;">老蒋朋友圈</span>）</p>
        <?php
        // 显示批量处理的结果消息
        if (isset($_GET['processed']) && $_GET['processed'] > 0) {
            echo '<div class="notice notice-success"><p>' . 
                 sprintf(__('成功处理了 %d 篇文章。', 'to-slug'), intval($_GET['processed'])) .
                 '</p></div>';
        }
        ?>

        <form action='options.php' method='post'>
            <?php
            settings_fields('toslug');
            do_settings_sections('to-slug');
            submit_button();
            ?>
        </form>
        
        <hr>
        <h3><?php _e('批量处理文章', 'to-slug'); ?></h3>
        <p><?php _e('使用此功能批量处理文章。这将生成新别名用于选中的文章。', 'to-slug'); ?></p>
        
        <form method="post" action="">
            <?php wp_nonce_field('toslug_bulk_action', 'toslug_bulk_nonce'); ?>
            
            <p>
                <label>
                    <input type="radio" name="bulk_action_type" value="new_only" checked>
                    <?php _e('只处理没有别名的文章', 'to-slug'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="radio" name="bulk_action_type" value="all">
                    <?php _e('处理所有文章（会覆盖现有别名）', 'to-slug'); ?>
                </label>
            </p>
            
            <?php submit_button(__('处理文章', 'to-slug'), 'secondary', 'toslug_bulk_process'); ?>
        </form>
    </div>
    <p><img width="150" height="150" src="<?php echo plugins_url('/images/wechat.png', __FILE__); ?>" alt="扫码关注公众号" /></p>
    <?php
}

// Handle bulk processing
add_action('admin_init', 'toslug_handle_bulk_process');
function toslug_handle_bulk_process() {
    if (!isset($_POST['toslug_bulk_process']) || !isset($_POST['toslug_bulk_nonce'])) {
        return;
    }

    if (!wp_verify_nonce($_POST['toslug_bulk_nonce'], 'toslug_bulk_action')) {
        wp_die(__('Security check failed', 'to-slug'));
    }

    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions', 'to-slug'));
    }

    $options = get_option('toslug_options', array());
    if (!isset($options['enabled']) || !$options['enabled']) {
        wp_die(__('Plugin must be enabled to process posts', 'to-slug'));
    }

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => -1,
        'post_status' => 'publish'
    );

    // 如果只处理没有slug的文章
    if ($_POST['bulk_action_type'] === 'new_only') {
        $args['post_name'] = ''; // 只获取没有slug的文章
    }

    $posts = get_posts($args);
    $processed = 0;

    foreach ($posts as $post) {
        // 对于new_only模式，跳过已有slug的文章
        if ($_POST['bulk_action_type'] === 'new_only' && !empty($post->post_name)) {
            continue;
        }

        $new_slug = toslug_generate_new_slug();
        
        wp_update_post(array(
            'ID' => $post->ID,
            'post_name' => $new_slug
        ));
        
        $processed++;
    }

    // 重定向回设置页面并显示结果
    wp_redirect(add_query_arg('processed', $processed, admin_url('options-general.php?page=to-slug')));
    exit;
}

// Add settings link on plugin page
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'toslug_settings_link');
function toslug_settings_link($links) {
    $settings_link = '<a href="options-general.php?page=to-slug">' . __('Settings', 'to-slug') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
} 