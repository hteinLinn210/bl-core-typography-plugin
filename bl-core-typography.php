<?php
/**
 * Plugin Name: BL Core Typography
 * Description: Loads Bold Label core typography tokens globally.
 * Version: 1.3.1
 * Update URI: https://github.com/hteinLinn210/bl-core-typography-plugin
 */

if (!defined('ABSPATH')) exit;

function bl_core_typography_register_updates() {
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (PHP_VERSION_ID < 70400 || !extension_loaded('json') || !is_readable($autoload)) {
        return;
    }

    require_once $autoload;

    $checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
        'https://github.com/hteinLinn210/bl-core-typography-plugin',
        __FILE__,
        'bl-core-typography'
    );
    $checker->setBranch('main');

    $github = $checker->getVcsApi();
    $github->enableReleaseAssets('/\Abl-core-typography\.zip\z/', $github::REQUIRE_RELEASE_ASSETS);
    $github->setReleaseFilter(static function ($version, $release) {
        return preg_match('/\Av(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\z/', $release->tag_name) === 1;
    }, $github::RELEASE_FILTER_SKIP_PRERELEASE, 1);

    // Keep update checks on the latest published release, even when its ZIP is missing.
    $checker->addFilter('vcs_update_detection_strategies', static function ($strategies) use ($github) {
        return array_intersect_key($strategies, [$github::STRATEGY_LATEST_RELEASE => true]);
    });
}
add_action('plugins_loaded', 'bl_core_typography_register_updates');

function bl_get_typography_paths() {
    $upload_dir = wp_upload_dir();
    $base_dir = $upload_dir['basedir'] . '/bl-core-typography';
    $base_url = $upload_dir['baseurl'] . '/bl-core-typography';
    
    return [
        'base_dir'  => $base_dir,
        'base_url'  => $base_url,
        'css_file'  => $base_dir . '/dynamic-typography.css',
        'css_url'   => $base_url . '/dynamic-typography.css',
        'fonts_dir' => $base_dir . '/fonts/',
        'fonts_url' => $base_url . '/fonts/'
    ];
}

function bl_core_typography_migrate_to_uploads() {
    $version = get_option('bl_core_typography_version', '0');
    if ($version === '1.1.1') return;

    $paths = bl_get_typography_paths();
    
    if (!file_exists($paths['fonts_dir'])) {
        wp_mkdir_p($paths['fonts_dir']);
    }
    
    // Copy the default fonts from assets/fonts to uploads/fonts ONLY if they don't exist
    $plugin_fonts = plugin_dir_path(__FILE__) . 'fonts/';
    if (is_dir($plugin_fonts)) {
        $files = scandir($plugin_fonts);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && $file !== '.DS_Store') {
                $source = $plugin_fonts . $file;
                $dest = $paths['fonts_dir'] . $file;
                if (!file_exists($dest)) {
                    copy($source, $dest);
                }
            }
        }
    }

    // Migrate old core-typography.css to wp_options and delete it
    $old_css_file = $paths['base_dir'] . '/core-typography.css';
    if (file_exists($old_css_file)) {
        $css_content = file_get_contents($old_css_file);
        
        // Migrate tokens
        $body = '';
        $heading = '';
        if (preg_match('/--bl-font-body:\s*"([^"]+)"/', $css_content, $m)) $body = $m[1];
        if (preg_match('/--bl-font-heading:\s*(?:(var\([^)]+\))|"([^"]+)")/', $css_content, $m)) {
            $heading = !empty($m[1]) ? $m[1] : (!empty($m[2]) ? $m[2] : '');
        }
        
        $tokens = get_option('bl_core_typography_tokens');
        if (!$tokens) {
            update_option('bl_core_typography_tokens', ['heading' => $heading ?: 'var(--bl-font-body)', 'body' => $body ?: 'BL Inter']);
        }
        
        // Migrate font metadata
        $metadata = get_option('bl_core_typography_fonts');
        if (!$metadata) {
            $metadata = [];
            if (preg_match_all("/@font-face\s*\{[^{}]*font-family:\s*[\"']?([^\"']+)[\"']?[^{}]*url\([\"']?(?:fonts\/)?([^\"')]+)[\"']?\)[^{}]*font-weight:\s*([^;]+);[^{}]*font-style:\s*([^;]+);[^{}]*font-display:\s*([^;]+);[^{}]*\}/i", $css_content, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $family = trim($match[1]);
                    $file = basename($match[2]);
                    if ($family === 'BL Dynamic Heading' || $family === 'BL Dynamic Body') continue;
                    
                    $metadata[$file] = [
                        'family' => $family,
                        'weight' => trim($match[3]),
                        'style' => trim($match[4]),
                        'display' => trim($match[5])
                    ];
                }
            }
            update_option('bl_core_typography_fonts', $metadata);
        }
        
        // Remove the old static/dynamic merged file
        unlink($old_css_file); 
    } else {
        // First time initialization (if no old file)
        $tokens = get_option('bl_core_typography_tokens');
        if (!$tokens) {
            update_option('bl_core_typography_tokens', ['heading' => 'var(--bl-font-body)', 'body' => 'BL Inter']);
            
            $metadata = [
                'Inter-roman.var.woff2' => [
                    'family' => 'BL Inter',
                    'weight' => '100 900',
                    'style' => 'normal',
                    'display' => 'swap'
                ],
                'Satoshi-Variable.woff2' => [
                    'family' => 'BL Satoshi',
                    'weight' => '100 900',
                    'style' => 'normal',
                    'display' => 'swap'
                ]
            ];
            update_option('bl_core_typography_fonts', $metadata);
        }
    }
    
    // Always rebuild dynamic file on init to ensure it's up to date
    bl_sync_fonts_from_directory();
    
    update_option('bl_core_typography_version', '1.1.1');
}
add_action('admin_init', 'bl_core_typography_migrate_to_uploads');

function bl_core_typography_enqueue() {
    $paths = bl_get_typography_paths();
    
    if (!file_exists($paths['css_file'])) {
        bl_core_typography_migrate_to_uploads(); // Try full migration first
        bl_sync_fonts_from_directory(); // Ensure file is rebuilt if migration was already skipped
    }

    // 1. Enqueue Static Core Assets
    wp_enqueue_style(
        'bl-core-typography-base',
        plugin_dir_url(__FILE__) . 'assets/core-typography.css',
        [],
        filemtime(plugin_dir_path(__FILE__) . 'assets/core-typography.css')
    );

    // 2. Enqueue Dynamic Customizations
    wp_enqueue_style(
        'bl-core-typography-dynamic',
        $paths['css_url'],
        ['bl-core-typography-base'], // Load dynamic after base
        file_exists($paths['css_file']) ? filemtime($paths['css_file']) : '1.0'
    );
}

// Frontend
add_action('wp_enqueue_scripts', 'bl_core_typography_enqueue', 20);

// Gutenberg editor
add_action('enqueue_block_editor_assets', 'bl_core_typography_enqueue', 20);

// Elementor preview canvas (NOT the editor UI)
add_action('elementor/preview/enqueue_styles', 'bl_core_typography_enqueue', 20);

// --- Admin Settings Page ---

function bl_core_typography_add_admin_menu() {
    add_menu_page(
        'Typography Settings',
        'Typography',
        'manage_options',
        'bl-core-typography',
        'bl_core_typography_settings_page',
        plugin_dir_url(__FILE__) . 'Logomark.svg',
        80
    );
}
add_action('admin_menu', 'bl_core_typography_add_admin_menu');

function bl_core_typography_admin_styles() {
    echo '<style>
        #toplevel_page_bl-core-typography .wp-menu-image img {
            width: 20px !important;
            height: 20px !important;
            padding-top: 6px !important;
            opacity: 1 !important;
        }
    </style>';
}
add_action('admin_head', 'bl_core_typography_admin_styles');

function bl_core_typography_admin_enqueue($hook) {
    if ('toplevel_page_bl-core-typography' !== $hook) {
        return;
    }
    wp_enqueue_style(
        'bl-typography-admin-style',
        plugin_dir_url(__FILE__) . 'assets/admin-settings.css',
        [],
        filemtime(plugin_dir_path(__FILE__) . 'assets/admin-settings.css')
    );
}
add_action('admin_enqueue_scripts', 'bl_core_typography_admin_enqueue');

function bl_get_available_fonts() {
    $metadata = get_option('bl_core_typography_fonts', []);
    $fonts = [];
    foreach ($metadata as $file => $data) {
        $fonts[] = $data['family'];
    }
    return array_unique($fonts);
}

function bl_get_current_typography_tokens() {
    return get_option('bl_core_typography_tokens', ['heading' => 'var(--bl-font-body)', 'body' => 'BL Inter']);
}

function bl_set_typography_tokens($heading, $body) {
    update_option('bl_core_typography_tokens', ['heading' => $heading, 'body' => $body]);
    bl_sync_fonts_from_directory();
}

function bl_sync_fonts_from_directory() {
    $paths = bl_get_typography_paths();
    $fonts_dir = $paths['fonts_dir'];
    
    $metadata = get_option('bl_core_typography_fonts', []);
    $changed = false;
    
    // 1. Remove deleted files from metadata
    foreach ($metadata as $file => $data) {
        if (!file_exists($fonts_dir . $file)) {
            unset($metadata[$file]);
            $changed = true;
        }
    }
    
    // 2. Add new files to metadata
    if (is_dir($fonts_dir)) {
        $files = scandir($fonts_dir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && $file !== '.DS_Store') {
                if (!isset($metadata[$file])) {
                    $family = preg_replace('/[^a-zA-Z0-9\s-]/', ' ', pathinfo($file, PATHINFO_FILENAME));
                    $metadata[$file] = [
                        'family' => $family,
                        'weight' => '400',
                        'style' => 'normal',
                        'display' => 'swap'
                    ];
                    $changed = true;
                }
            }
        }
    }
    
    if ($changed || empty($metadata)) {
        update_option('bl_core_typography_fonts', $metadata);
    }
    
    // 3. Rebuild the CSS file completely
    $css = "/* Dynamic Typography Generated File */\n\n";
    
    foreach ($metadata as $file => $data) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $format = $ext;
        if ($ext === 'ttf') $format = 'truetype';
        if ($ext === 'otf') $format = 'opentype';
        if ($ext === 'eot') $format = 'embedded-opentype';
        if ($ext === 'woff2') $format = 'woff2';
        
        $css .= "/* {$data['family']} ({$file}) */\n";
        $css .= "@font-face {\n";
        $css .= "   font-family: \"{$data['family']}\";\n";
        $css .= "   src: url(\"fonts/{$file}\") format(\"{$format}\");\n";
        $css .= "   font-weight: {$data['weight']};\n";
        $css .= "   font-style: {$data['style']};\n";
        $css .= "   font-display: {$data['display']};\n";
        $css .= "}\n\n";
    }
    
    $css .= "/* ---------- Tokens ---------- */\n";
    $tokens = bl_get_current_typography_tokens();
    $fallback = ", system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif";
    
    $css .= ":root {\n";
    if ($tokens['body']) {
        $css .= "   --bl-font-body: \"{$tokens['body']}\"{$fallback};\n";
    }
    if ($tokens['heading']) {
        if ($tokens['heading'] === 'var(--bl-font-body)') {
            $css .= "   --bl-font-heading: var(--bl-font-body);\n";
        } else {
            $css .= "   --bl-font-heading: \"{$tokens['heading']}\"{$fallback};\n";
        }
    }
    $css .= "}\n\n";
    
    // 4. Dynamic Aliases
    $css .= "/* BL Dynamic Aliases */\n";
    $heading_family = $tokens['heading'] === 'var(--bl-font-body)' ? $tokens['body'] : $tokens['heading'];
    $body_family = $tokens['body'];
    
    foreach ($metadata as $file => $data) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $format = $ext === 'ttf' ? 'truetype' : ($ext === 'otf' ? 'opentype' : ($ext === 'eot' ? 'embedded-opentype' : $ext));
        
        if ($data['family'] === $heading_family) {
            $css .= "@font-face {\n";
            $css .= "   font-family: \"BL Dynamic Heading\";\n";
            $css .= "   src: url(\"fonts/{$file}\") format(\"{$format}\");\n";
            $css .= "   font-weight: {$data['weight']};\n";
            $css .= "   font-style: {$data['style']};\n";
            $css .= "   font-display: {$data['display']};\n";
            $css .= "}\n";
        }
        
        if ($data['family'] === $body_family) {
            $css .= "@font-face {\n";
            $css .= "   font-family: \"BL Dynamic Body\";\n";
            $css .= "   src: url(\"fonts/{$file}\") format(\"{$format}\");\n";
            $css .= "   font-weight: {$data['weight']};\n";
            $css .= "   font-style: {$data['style']};\n";
            $css .= "   font-display: {$data['display']};\n";
            $css .= "}\n";
        }
    }
    $css .= "/* End BL Dynamic Aliases */\n";
    
    // 5. Only write to disk if the file doesn't exist or content has changed
    $current_css = file_exists($paths['css_file']) ? file_get_contents($paths['css_file']) : '';
    if ($current_css !== $css) {
        file_put_contents($paths['css_file'], $css);
    }
}

function bl_core_typography_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    bl_core_typography_migrate_to_uploads();

    $paths = bl_get_typography_paths();
    $fonts_dir = $paths['fonts_dir'];
    $upload_message = '';
    $upload_status = '';
    
    // Fetch initial fonts length for rules
    $fonts = [];
    if (is_dir($fonts_dir)) {
        $files = scandir($fonts_dir);
        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..' && $file !== '.DS_Store') {
                $fonts[] = $file;
            }
        }
    }

    // Handle Token Assignment Setup
    if (isset($_POST['bl_core_typography_assign_fonts']) && check_admin_referer('bl_core_typography_assign_fonts_action', 'bl_core_typography_assign_fonts_nonce')) {
        $body = sanitize_text_field(wp_unslash($_POST['body_font_family']));
        $heading = sanitize_text_field(wp_unslash($_POST['heading_font_family']));
        bl_set_typography_tokens($heading, $body);
        $upload_message = 'Typography assignments saved successfully!';
        $upload_status = 'success';
    }

    // Handle Delete
    if (isset($_POST['bl_core_typography_delete_font']) && isset($_POST['font_to_delete']) && check_admin_referer('bl_core_typography_delete_font_action', 'bl_core_typography_delete_font_nonce')) {
        $font_to_delete = basename(wp_unslash($_POST['font_to_delete']));
        if ($font_to_delete === 'Inter-roman.var.woff2') {
            $upload_message = 'Cannot delete the default Inter font.';
            $upload_status = 'error';
        } else {
            $target_file = $fonts_dir . $font_to_delete;
            
            if (!empty($font_to_delete) && $font_to_delete !== '.' && $font_to_delete !== '..' && file_exists($target_file)) {
                if (unlink($target_file)) {
                    bl_sync_fonts_from_directory(); // Rebuilds the dynamic CSS without the deleted font
                    
                    $fonts = array_diff($fonts, [$font_to_delete]);
                    $fonts = array_values($fonts);
                    
                    $upload_message = 'Font deleted securely and removed from CSS.';
                    $upload_status = 'success';
                } else {
                    $upload_message = 'Failed to delete font (permissions issue).';
                    $upload_status = 'error';
                }
            } else {
                $upload_message = 'Invalid font file or file does not exist.';
                $upload_status = 'error';
            }
        }
    }

    // Handle Upload
    if (isset($_POST['bl_core_typography_upload_font']) && check_admin_referer('bl_core_typography_upload_font_action', 'bl_core_typography_upload_font_nonce')) {
        if (!empty($_FILES['font_file']['name'])) {
            $file = $_FILES['font_file'];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $file_name = sanitize_file_name($file['name']);
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                $allowed_exts = ['woff', 'woff2', 'ttf', 'otf', 'eot'];
                
                if (in_array($file_ext, $allowed_exts)) {
                    $target_file = $fonts_dir . $file_name;
                    
                    if (move_uploaded_file($file['tmp_name'], $target_file)) {
                        $family = sanitize_text_field($_POST['font_family']);
                        $weight = sanitize_text_field($_POST['font_weight']);
                        $style = sanitize_text_field($_POST['font_style']);
                        $display = sanitize_text_field($_POST['font_display']);
                        
                        // Save metadata
                        $metadata = get_option('bl_core_typography_fonts', []);
                        $metadata[$file_name] = [
                            'family' => $family,
                            'weight' => $weight,
                            'style' => $style,
                            'display' => $display
                        ];
                        update_option('bl_core_typography_fonts', $metadata);
                        
                        bl_sync_fonts_from_directory(); // Rebuild CSS
                        
                        $upload_message = 'Font uploaded and added to CSS successfully!';
                        $upload_status = 'success';
                    } else {
                        $upload_message = 'Error moving the uploaded file. Check folder permissions.';
                        $upload_status = 'error';
                    }
                } else {
                    $upload_message = 'Invalid file type. Only ' . implode(', ', $allowed_exts) . ' are allowed.';
                    $upload_status = 'error';
                }
            } else {
                $upload_message = 'Upload error code: ' . intval($file['error']);
                $upload_status = 'error';
            }
        } else {
            $upload_message = 'No file selected.';
            $upload_status = 'error';
        }
    }

    $fonts = [];
    
    if (is_dir($fonts_dir)) {
        $files = scandir($fonts_dir);
        foreach ($files as $file) {
            // Exclude normal hidden files or system files
            if ($file !== '.' && $file !== '..' && $file !== '.DS_Store') {
                $fonts[] = $file;
            }
        }
    }
    
    $available_fonts = bl_get_available_fonts();
    
    // Automatically assign if only one font exists in the system
    if (count($available_fonts) === 1) {
        $only_family = reset($available_fonts);
        $current_tokens = bl_get_current_typography_tokens();
        if ($current_tokens['body'] !== $only_family || $current_tokens['heading'] !== 'var(--bl-font-body)') {
            bl_set_typography_tokens('var(--bl-font-body)', $only_family);
        }
    }
    
    $current_tokens = bl_get_current_typography_tokens();
    
    include plugin_dir_path(__FILE__) . 'components/admin-settings-page.php';
}

// --- Elementor Integration ---

// 1. Register Custom Font Groups in Elementor
add_filter('elementor/fonts/groups', 'bl_register_elementor_font_groups');
function bl_register_elementor_font_groups($font_groups) {
    $font_groups['bl-dynamic-fonts'] = 'Bold Label Dynamic (Recommended)';
    $font_groups['bl-specific-fonts'] = 'Bold Label Specific Fonts';
    return $font_groups;
}

// 2. Add our custom fonts to Elementor's Font Family dropdown
add_filter('elementor/fonts/additional_fonts', 'bl_add_fonts_to_elementor');
function bl_add_fonts_to_elementor($additional_fonts) {
    // Add the dynamic aliases first so they appear at the top under the dynamic group
    $additional_fonts['BL Dynamic Heading'] = 'bl-dynamic-fonts';
    $additional_fonts['BL Dynamic Body'] = 'bl-dynamic-fonts';
    
    $available_fonts = bl_get_available_fonts();
    foreach ($available_fonts as $font) {
        // Add specific fonts under the specific group
        $additional_fonts[$font] = 'bl-specific-fonts';
    }
    return $additional_fonts;
}
