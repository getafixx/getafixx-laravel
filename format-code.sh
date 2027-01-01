#!/usr/bin/env bash
# Run before every commit.
set -e
cd "$(dirname "$0")"
./vendor/bin/pint
