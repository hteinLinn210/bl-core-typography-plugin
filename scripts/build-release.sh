#!/usr/bin/env bash
set -euo pipefail

root_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)
slug=bl-core-typography
tag=${1:-}
tag_pattern='^v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$'
if [[ $# -ne 1 || ! "$tag" =~ $tag_pattern ]]; then
    printf 'Usage: bash scripts/build-release.sh vMAJOR.MINOR.PATCH\n' >&2
    exit 1
fi

version=$(awk '/^[[:space:]]*\*[[:space:]]+Version:[[:space:]]+/ { print $NF; exit }' "$root_dir/$slug.php")
if [[ "$tag" != "v$version" ]]; then
    printf 'Release tag %s does not match plugin version %s.\n' "$tag" "${version:-<missing>}" >&2
    exit 1
fi

output_dir="$root_dir/dist"
mkdir -p "$output_dir"
build_dir=$(mktemp -d "$output_dir/.release.XXXXXXXX")
trap 'rm -rf -- "$build_dir"' EXIT
package_dir="$build_dir/$slug"

cp "$root_dir/composer.json" "$root_dir/composer.lock" "$build_dir/"
COMPOSER_ROOT_VERSION="$version" composer --working-dir="$build_dir" \
    install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-plugins --no-scripts

stage_file() {
    local source=$1 relative_path=$2 destination="$package_dir/$2"
    if [[ ! -f "$source" || -L "$source" ]]; then
        printf 'Expected a regular release file at %s.\n' "$relative_path" >&2
        exit 1
    fi

    mkdir -p "$(dirname -- "$destination")"
    install -m 0644 "$source" "$destination"
    if [[ "$relative_path" == *.php ]]; then
        php -l "$destination" > "$build_dir/lint.log" || { cat "$build_dir/lint.log" >&2; exit 1; }
    fi
    # Use a common ZIP timestamp so file checkout and build times do not affect the archive.
    TZ=UTC touch -t 198001010000.00 "$destination"
}

for file in "$slug.php" Inter-OFL.txt Logomark.svg \
    assets/admin-settings.css assets/core-typography.css \
    components/admin-settings-page.php components/assign-fonts.php \
    components/upload-font.php components/uploaded-fonts.php \
    fonts/Inter-roman.var.woff2; do
    stage_file "$root_dir/$file" "$file"
done

# Composer installs a clean copy from the lock. Keep runtime code, translations, and licenses.
puc_dir=vendor/yahnis-elsts/plugin-update-checker
(
    cd "$build_dir"
    printf '%s\n' vendor/autoload.php vendor/composer/LICENSE \
        "$puc_dir/license.txt" "$puc_dir/plugin-update-checker.php" "$puc_dir/load-v6p0.php" \
        "$puc_dir/css/puc-debug-bar.css" "$puc_dir/js/debug-bar.js"
    find vendor/composer "$puc_dir/Puc" "$puc_dir/vendor" -type f -name '*.php' -print
    find "$puc_dir/languages" -type f -name '*.mo' -print
) > "$build_dir/vendor-files.txt"
while IFS= read -r file; do
    stage_file "$build_dir/$file" "$file"
done < "$build_dir/vendor-files.txt"

archive="$build_dir/$slug.zip"
(
    cd "$build_dir"
    find "$slug" -type f -print | LC_ALL=C sort | TZ=UTC zip -q -X "$archive" -@
)
unzip -tq "$archive"
mv -f "$archive" "$output_dir/$slug.zip"
printf 'Built %s for %s.\n' "$output_dir/$slug.zip" "$tag"
