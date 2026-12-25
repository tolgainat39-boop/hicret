#!/usr/bin/env bash
set -euo pipefail
root=$(mktemp -d)
trap 'rm -rf "$root"' EXIT
export root
app="$root/hicret-app"
mkdir -p "$app/public/build" "$app/vendor"
echo '{}' >"$app/public/build/manifest.json"
touch "$app/vendor/autoload.php"
sed -e 's/(( EUID == 0 ))/true/' -e 's|state=/root/|state=$root/|' deploy/plesk-auto-db.sh >"$root/test.sh"
plesk(){
    if [[ "$1" == db ]]; then echo "$(id -un) $root"; return; fi
    case "$3" in
        --create) echo "$4" >>"$root/created";;
        --create-dbuser)
            [[ "$6" == '' && -n "$PSA_PASSWORD" && "$*" != *"$PSA_PASSWORD"* ]] || return 1
            [[ -f "$root/ready" ]] || return 2
            echo "$PSA_PASSWORD" >"$root/secret";;
        *) return 1;;
    esac
}
runuser(){
    shift 3
    if [[ "$1" == bash ]]; then
        rm .hicret-installing
    elif [[ "$#" -eq 3 ]]; then
        mapfile -t args
        [[ "${args[2]}" == "$(cat "$root/created")" && "${args[4]}" == "$(cat "$root/secret")" ]] || return 1
        echo saved >.env
        touch .hicret-installing
    fi
}
export -f plesk runuser
if bash "$root/test.sh"; then exit 1; fi
touch "$root/ready"
bash "$root/test.sh" >"$root/output"
[[ $(wc -l <"$root/created") == 1 && ! -e "$root/.hicretendustri-db-init/credentials" ]]
if grep -Fqf "$root/secret" "$root/output"; then exit 1; fi
if bash "$root/test.sh" 2>/dev/null; then exit 1; fi
[[ $(cat "$app/.env") == saved ]]
echo 'Simülasyon geçti.'
