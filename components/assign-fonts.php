<?php if (!defined('ABSPATH')) exit; ?>
<tr>
    <th scope="row">Assign Active Fonts</th>
    <td>
        <form method="post" action="">
            <?php wp_nonce_field('bl_core_typography_assign_fonts_action', 'bl_core_typography_assign_fonts_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th><label for="body_font_family">Body Font</label></th>
                    <td>
                        <select name="body_font_family" id="body_font_family">
                            <?php foreach ($available_fonts as $font_fam): ?>
                                <option value="<?php echo esc_attr($font_fam); ?>" <?php selected($current_tokens['body'], $font_fam); ?>>
                                    <?php echo esc_html($font_fam); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="heading_font_family">Heading Font</label></th>
                    <td>
                        <select name="heading_font_family" id="heading_font_family">
                            <option value="var(--bl-font-body)" <?php selected($current_tokens['heading'], 'var(--bl-font-body)'); ?>>Same as Body Font</option>
                            <?php foreach ($available_fonts as $font_fam): ?>
                                <option value="<?php echo esc_attr($font_fam); ?>" <?php selected($current_tokens['heading'], $font_fam); ?>>
                                    <?php echo esc_html($font_fam); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
            </table>
            <p class="submit" style="margin-bottom:0; padding-bottom:0;">
                <button type="submit" name="bl_core_typography_assign_fonts" class="button button-primary">Save Assignments</button>
            </p>
        </form>
    </td>
</tr>
