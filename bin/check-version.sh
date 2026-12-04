#!/usr/bin/env bash
# Verify that a release tag (e.g. v1.2.3) matches every version string in the plugin.
set -euo pipefail
TAG="${1:?usage: check-version.sh vX.Y.Z}"
VERSION="${TAG#v}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

if ! [[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	echo "Tag '$TAG' is not a stable semantic version (vX.Y.Z)." >&2
	exit 1
fi
HEADER="$(grep -m1 -E '^\s*\*\s*Version:' "$ROOT/advercio-news-core.php" | awk '{print $NF}')"
CONSTANT="$(grep -m1 "ADVERCIO_NEWS_CORE_VERSION'," "$ROOT/advercio-news-core.php" | sed -E "s/.*'([0-9.]+)'.*/\1/")"
STABLE="$(grep -m1 '^Stable tag:' "$ROOT/readme.txt" | awk '{print $NF}')"
fail=0
for pair in "plugin header:$HEADER" "ADVERCIO_NEWS_CORE_VERSION:$CONSTANT" "readme.txt Stable tag:$STABLE"; do
	name="${pair%%:*}"; value="${pair#*:}"
	if [ "$value" != "$VERSION" ]; then
		echo "$name is '$value', expected '$VERSION'" >&2
		fail=1
	fi
done
if ! grep -q "## \[$VERSION\]" "$ROOT/CHANGELOG.md"; then
	echo "CHANGELOG.md has no '## [$VERSION]' section" >&2
	fail=1
fi
exit $fail
