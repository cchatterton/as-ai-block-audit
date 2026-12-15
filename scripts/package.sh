#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
rm -f as-ai-block-audit.zip
mkdir -p .package/as-ai-block-audit
cp as-ai-block-audit.php readme.txt LICENSE .package/as-ai-block-audit/
cp -R includes assets .package/as-ai-block-audit/
rm -f as-ai-block-audit.zip
(cd .package && zip -q -r ../as-ai-block-audit.zip as-ai-block-audit)
rm -rf .package
unzip -tq as-ai-block-audit.zip
