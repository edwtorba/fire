# FIRE shell helper.
#
# Defines a `fire` command that finds the closest vendor/bin/fire, walking up
# from the current directory, and runs it with the given arguments. It works
# from any subfolder of a project and with any vendor name of the package.
#
# Compatible with bash and zsh (macOS, Linux and WSL). Install it with:
#   curl -fsSL https://raw.githubusercontent.com/edwtorba/fire/3.x/assets/shell/fire.sh >> ~/."$(basename "$SHELL")"rc
fire() {
  local dir="$PWD"
  while [ "$dir" != "/" ]; do
    if [ -x "$dir/vendor/bin/fire" ]; then
      "$dir/vendor/bin/fire" "$@"
      return
    fi
    dir="$(dirname "$dir")"
  done
  echo "Fire not found. Run: composer require --dev edwtorba/fire" >&2
  return 1
}
