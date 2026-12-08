<?php if (!defined('ABSPATH')) exit; ?>
<tr>
    <th scope="row">Uploaded Fonts in <code>uploads/bl-core-typography/fonts/</code></th>
    <td>
        <?php if (empty($fonts)): ?>
            <p>No fonts found in the directory.</p>
        <?php else: ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Font File</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fonts as $font): ?>
                        <tr>
                            <td><strong><?php echo esc_html($font); ?></strong></td>
                            <td>
                                <form method="post" action="" style="display:inline-block;">
                                    <?php wp_nonce_field('bl_core_typography_delete_font_action', 'bl_core_typography_delete_font_nonce'); ?>
                                    <input type="hidden" name="font_to_delete" value="<?php echo esc_attr($font); ?>">
                                    <?php if ($font === 'Inter-roman.var.woff2'): ?>
                                        <button type="button" class="button-link-delete" disabled title="Cannot delete the default fallback font.">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="bl_core_typography_delete_font" class="button-link-delete" onclick="return confirm('Are you sure you want to delete this font?');">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </td>
</tr>
