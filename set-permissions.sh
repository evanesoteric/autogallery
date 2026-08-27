#!/bin/sh
# ============================================================================
#  autogallery — set file permissions and ownership
#
#  Run this once after uploading, and again any time you add pictures over a
#  method that leaves them with odd permissions (some FTP clients do).
#
#  The rule it follows is "least privilege": everything is read-only except
#  the one folder the site genuinely needs to write to — cache/, where it
#  stores resized thumbnails. Your code and your pictures cannot be altered by
#  the web server, so a flaw in the web server can't alter them either.
#
#  USAGE
#    ./set-permissions.sh                 # just set the modes (read-only code)
#    ./set-permissions.sh -u www-data     # also set owner to www-data
#    ./set-permissions.sh -u www-data -g www-data
#    sudo ./set-permissions.sh -u www-data -g www-data   # if not already owner
#
#  If you don't know your web server's user, leave -u off: the script will
#  still set sensible modes, and print how to find the user so you can rerun.
# ============================================================================

set -eu

# --- where we are ----------------------------------------------------------
# Resolve the directory this script lives in, so it works from anywhere.
# Unset CDPATH first so a configured value can't redirect the cd below.
unset CDPATH
DIR=$(cd -- "$(dirname -- "$0")" && pwd -P)

# --- options ---------------------------------------------------------------
OWNER=""
GROUP=""
DRY_RUN=0

usage() {
    # Print the comment banner at the top of this file (everything between the
    # first two lines of ===== rule), with the leading "# " stripped.
    awk '
        /^# ={10,}/ { rule++; if (rule == 2) exit; next }
        rule == 1   { sub(/^# ?/, ""); print }
    ' "$0"
    exit "${1:-0}"
}

while [ $# -gt 0 ]; do
    case "$1" in
        -u|--user)   OWNER="${2:-}"; shift 2 ;;
        -g|--group)  GROUP="${2:-}"; shift 2 ;;
        -n|--dry-run) DRY_RUN=1; shift ;;
        -h|--help)   usage 0 ;;
        *) echo "autogallery: unknown option '$1'" >&2; usage 1 ;;
    esac
done

# A group defaults to the owner when only -u was given (the usual case).
if [ -n "$OWNER" ] && [ -z "$GROUP" ]; then
    GROUP="$OWNER"
fi

# --- helpers ---------------------------------------------------------------
# Run a command, or just print it in dry-run mode.
run() {
    if [ "$DRY_RUN" -eq 1 ]; then
        echo "  would run: $*"
    else
        "$@"
    fi
}

say() { printf '%s\n' "$*"; }

# --- sanity ----------------------------------------------------------------
if [ ! -f "$DIR/config.php" ] || [ ! -f "$DIR/index.php" ]; then
    echo "autogallery: this doesn't look like the autogallery folder" >&2
    echo "  (no config.php / index.php in $DIR)" >&2
    exit 1
fi

cd "$DIR"

say "autogallery — setting permissions in:"
say "  $DIR"
[ "$DRY_RUN" -eq 1 ] && say "  (dry run — nothing will actually change)"
say ""

# --- ownership -------------------------------------------------------------
# Only touch ownership if an owner was given. Changing owner usually needs
# root, so this is opt-in.
if [ -n "$OWNER" ]; then
    if ! id -u "$OWNER" >/dev/null 2>&1; then
        echo "autogallery: user '$OWNER' does not exist on this system" >&2
        exit 1
    fi
    say "Ownership -> ${OWNER}:${GROUP}"
    run chown -R "${OWNER}:${GROUP}" "$DIR"
    say ""
fi

# --- directories: 755, files: 644 -----------------------------------------
# Directories need the execute bit to be enterable; files do not. Nothing here
# should be executable, and nothing here is writable by anyone but the owner.
say "Directories -> 755, files -> 644"
run find "$DIR" -type d -exec chmod 755 {} +
run find "$DIR" -type f -exec chmod 644 {} +

# --- this script stays runnable -------------------------------------------
run chmod 755 "$DIR/set-permissions.sh"

# --- the one writable place: cache/ ---------------------------------------
# The web server writes resized thumbnails and a small dimensions file here,
# and nowhere else. Directories 775 and files 664 so the server's group can
# write; if the server runs as your own user, 755/644 already suffice, but
# 775/664 is the safe default that works either way.
if [ -d "$DIR/cache" ]; then
    say "Cache (writable) -> directories 775, files 664"
    run find "$DIR/cache" -type d -exec chmod 775 {} +
    # There may be no files yet on a fresh install; that's fine.
    run find "$DIR/cache" -type f -exec chmod 664 {} + 2>/dev/null || true
else
    say "Creating writable cache/thumbs ..."
    run mkdir -p "$DIR/cache/thumbs"
    run chmod 775 "$DIR/cache" "$DIR/cache/thumbs"
fi

say ""
say "Done."

# --- guidance if ownership was skipped ------------------------------------
if [ -z "$OWNER" ]; then
    say ""
    say "Ownership was left unchanged. If the site can't save thumbnails, it's"
    say "usually because cache/ isn't owned by the web server. Find its user with:"
    say ""
    say "    ps aux | grep -E 'apache|httpd|nginx|php-fpm' | grep -v grep"
    say ""
    say "then rerun, for example:"
    say ""
    say "    sudo ./set-permissions.sh -u www-data -g www-data"
    say ""
    say "(Common users: www-data on Debian/Ubuntu, apache or nginx on"
    say " RHEL/CentOS/Fedora. On shared hosting it's often your own login"
    say " name — in which case you don't need sudo and can skip -u entirely.)"
fi
