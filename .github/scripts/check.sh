#!/usr/bin/env bash
# Shared checks for the release and beta workflows.
# Writes "version" and "publish" (true/false) to $GITHUB_OUTPUT.
set -euo pipefail

version=$(sed -nE "s/^define\('APP_VERSION', '([^']+)'\).*/\1/p" includes/version.php)
if ! [[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "::error file=includes/version.php::APP_VERSION must look like 1.2.3, found '$version'"
    exit 1
fi
echo "version=$version" >> "$GITHUB_OUTPUT"

# Final releases only, with or without a leading "v"
released=$(git tag --list | sed -nE 's/^v?([0-9]+\.[0-9]+\.[0-9]+)$/\1/p' | sort -V)
if grep -qxF "$version" <<< "$released"; then
    echo "::notice::Version $version is already released. Nothing to do. For a new release, raise APP_VERSION in includes/version.php."
    echo "publish=false" >> "$GITHUB_OUTPUT"
    exit 0
fi

latest=$(tail -n 1 <<< "$released")
if [ -n "$latest" ] && [ "$(printf '%s\n%s\n' "$latest" "$version" | sort -V | tail -n 1)" != "$version" ]; then
    echo "::error file=includes/version.php::Version $version is older than the latest release $latest"
    exit 1
fi

failed=0
while IFS= read -r -d '' file; do
    php -l "$file" > /dev/null || { echo "::error file=$file::PHP syntax error"; failed=1; }
done < <(git ls-files -z '*.php')
[ "$failed" -eq 0 ]

echo "publish=true" >> "$GITHUB_OUTPUT"
