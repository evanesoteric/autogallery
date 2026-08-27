#!/bin/sh
# ============================================================================
#  autogallery — build and run the local test container with Podman
#
#  This is the Podman equivalent of the old Docker workflow. It builds the
#  image and serves the current folder so you can edit files and refresh.
#
#  USAGE
#    ./podman-run.sh              # build (if needed) and run on port 8080
#    ./podman-run.sh 9000         # use a different host port
#    ./podman-run.sh --build      # force a rebuild, then run
#
#  Then open http://localhost:8080  (or whatever port you chose).
#  Ctrl-C stops it; --rm means nothing is left behind.
# ============================================================================

set -eu

IMAGE="autogallery-php"
PORT="8080"
FORCE_BUILD=0

for arg in "$@"; do
    case "$arg" in
        --build) FORCE_BUILD=1 ;;
        ''|*[!0-9]*) echo "autogallery: ignoring unrecognised argument '$arg'" >&2 ;;
        *) PORT="$arg" ;;
    esac
done

# Resolve the project directory so this runs from anywhere.
unset CDPATH
DIR=$(cd -- "$(dirname -- "$0")" && pwd -P)
cd "$DIR"

if [ ! -f "$DIR/Containerfile" ]; then
    echo "autogallery: no Containerfile here ($DIR)" >&2
    exit 1
fi

if ! command -v podman >/dev/null 2>&1; then
    echo "autogallery: podman is not installed or not on PATH" >&2
    exit 1
fi

# Build if the image is missing or a rebuild was requested.
if [ "$FORCE_BUILD" -eq 1 ] || ! podman image exists "$IMAGE" 2>/dev/null; then
    echo "Building $IMAGE ..."
    podman build -t "$IMAGE" "$DIR"
fi

# --userns=keep-id maps your host user into the container so files the app
# writes to cache/ stay owned by you rather than a high subuid. It only applies
# (and only works) in rootless mode; under rootful podman it's rejected, so we
# leave it off there. The :z on the volume relabels for SELinux and is harmless
# where SELinux isn't in use.
USERNS=""
if podman info --format '{{.Host.Security.Rootless}}' 2>/dev/null | grep -qi true; then
    USERNS="--userns=keep-id"
fi

echo "Serving $DIR on http://localhost:$PORT  (Ctrl-C to stop)"
# shellcheck disable=SC2086  # USERNS is intentionally word-split (empty or one flag)
exec podman run --rm \
    -p "$PORT:80" \
    -v "$DIR:/var/www/html:z" \
    $USERNS \
    "$IMAGE"
