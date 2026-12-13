#!/usr/bin/env bash
# Removes the scratch container and volume created by run.sh. They hold the unscrubbed restore until removed.
set -euo pipefail

docker rm -f gp-scrub
docker volume rm gp-scrub-data
