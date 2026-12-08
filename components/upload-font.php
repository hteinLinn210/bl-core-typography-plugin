<?php if (!defined('ABSPATH')) exit; ?>
<tr>
    <th scope="row">Uploaded New Font</th>
    <td>
        <form method="post" action="" enctype="multipart/form-data">
            <?php wp_nonce_field('bl_core_typography_upload_font_action', 'bl_core_typography_upload_font_nonce'); ?>
            <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('media-form')); ?>">
            
            <table class="form-table">
                <tr>
                    <th><label for="font_file">Font File</label></th>
                    <td><input type="file" name="font_file" id="font_file" accept=".woff,.woff2,.ttf,.otf,.eot" required></td>
                </tr>
                <tr>
                    <th><label for="font_family">Font Family Name</label></th>
                    <td><input type="text" name="font_family" id="font_family" placeholder="e.g. Roboto" required></td>
                </tr>
                <tr>
                    <th><label for="font_weight">Font Weight</label></th>
                    <td>
                        <select name="font_weight" id="font_weight">
                            <option value="100">100 - Thin</option>
                            <option value="200">200 - Extra Light</option>
                            <option value="300">300 - Light</option>
                            <option value="400" selected>400 - Normal</option>
                            <option value="500">500 - Medium</option>
                            <option value="600">600 - Semi Bold</option>
                            <option value="700">700 - Bold</option>
                            <option value="800">800 - Extra Bold</option>
                            <option value="900">900 - Black</option>
                            <option value="100 900">Variable (100 900)</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="font_style">Font Style</label></th>
                    <td>
                        <select name="font_style" id="font_style">
                            <option value="normal">normal</option>
                            <option value="italic">italic</option>
                            <option value="oblique">oblique</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="font_display">Font Display</label></th>
                    <td>
                        <select name="font_display" id="font_display">
                            <option value="swap" selected>swap</option>
                            <option value="auto">auto</option>
                            <option value="block">block</option>
                            <option value="fallback">fallback</option>
                            <option value="optional">optional</option>
                        </select>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" name="bl_core_typography_upload_font" class="button button-primary">Upload Font &amp; Add to CSS</button>
            </p>
            <p class="description">Allowed types: woff, woff2, ttf, otf, eot. This will also automatically create the <code>@font-face</code> in the CSS file.</p>
        </form>
    </td>
</tr>
