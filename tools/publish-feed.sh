#!/usr/bin/env bash
# Run after release.yml succeeds, from a clean checkout of the merged release tag.
set -euo pipefail
version=${1:?Expected a numeric release version}
[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]
tag="v$version"
commit=$(git rev-parse "refs/tags/$tag^{commit}")
test "$(git rev-parse HEAD)" = "$commit"
test -z "$(git status --porcelain)"
git fetch origin main
git merge-base --is-ancestor "$commit" FETCH_HEAD
test "$(git ls-remote origin "refs/tags/$tag^{}" | cut -f1)" = "$commit"
python3 tests/check.py
zip="pkg_jtforum-$version.zip"
test "$(python3 -c 'from xml.etree import ElementTree as ET; print(ET.parse("updates/update.xml").findtext("update/version"))')" = "$version"
dir=$(mktemp -d)
trap 'rm -f "$dir/$zip" "$dir/$zip.sha256"; rmdir "$dir"' EXIT
for asset in "$zip" "$zip.sha256"; do
    curl -fsSL --proto '=https' --retry 3 \
        "https://github.com/joomtheme/JT-Forum/releases/download/$tag/$asset" -o "$dir/$asset"
    cmp "dist/$asset" "$dir/$asset"
done
(cd "$dir" && sha256sum -c "$zip.sha256")
# The update dialog must be able to fetch this version's changelog before discovery.
curl -fsSL --proto '=https' --retry 3 \
    "https://raw.githubusercontent.com/joomtheme/JT-Forum/$tag/updates/changelog.xml" | cmp updates/changelog.xml -
# Never force the feed branch. It must advance only to verified release commits.
git push origin "$commit:refs/heads/joomla-updates"
