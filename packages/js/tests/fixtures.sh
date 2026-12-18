#!/bin/bash

# Builds the fixtures the PHP tests read, failing on any step.

set -euo pipefail

sleep 900

cd "$( dirname "${BASH_SOURCE[0]}" )/.."

pnpm install --no-frozen-lockfile
bash tests/runner.sh
