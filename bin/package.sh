#!/bin/bash
# Builds dist/n-one-creations-upload.zip: everything the live server needs, nothing private.
# Run from the project folder:   bash bin/package.sh
set -e
cd "$(dirname "$0")/.."
mkdir -p dist
OUT="dist/n-one-creations-upload.zip"
rm -f "$OUT"
zip -r -q "$OUT" . \
  -x ".env" ".env.*" "*.DS_Store" ".git/*" ".gitignore" ".vscode/*" ".idea/*" \
  -x "dist/*" "tests/*" "storage/logs/*.log" "storage/mail/*.html" "storage/mail/*.txt" \
  -x "public/uploads/*.*" "dev-router.php" "*.md" "_to_delete/*"
# keep the empty-folder markers so storage/ and uploads/ exist on the server
zip -q "$OUT" storage/logs/.gitkeep storage/mail/.gitkeep public/uploads/.gitkeep live-env.example
echo "Created $OUT ($(du -h "$OUT" | cut -f1))"
echo "Next: follow DEPLOY.md step 4 to upload it."
