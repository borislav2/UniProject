#!/usr/bin/env bash
# Настройва няколко пощенски кутии за първи писма до нови бизнеси (на отделен домейн), с въртене, загряване и дневна квота на всяка.
# Пуска се като потребител 'deploy' в папката на приложението:
#   bash deploy/configure-outreach-mailboxes.sh [брой кутии, по подразбиране 3]
# За всяка кутия пита: адрес, SMTP сървър (Google Workspace smtp.gmail.com, Zoho smtp.zoho.eu), порт, шифроване, вход, парола на приложение
# (скрито, не се показва и не се записва никъде освен в .env), име за подпис, най-много писма на ден и начална дата на загряването.
# Записва OUTREACH_MAILBOXES=1,2,3 и OUTREACH_MAIL_N_* в .env. Старата единична поща (OUTREACH_MAIL_*) се игнорира, докато има списък.
# Нищо не се изпраща. Проверка на всяка кутия: php artisan creatium:test-mail ime@example.com --mailer=outreach_1
set -euo pipefail

cd "$(dirname "$0")/.."
[ -f .env ] || { echo "Липсва .env в $(pwd)."; exit 1; }

COUNT="${1:-3}"
[[ "$COUNT" =~ ^[1-9][0-9]?$ ]] || { echo "Броят кутии трябва да е число от 1 до 99."; exit 1; }

set_env() {
    local key="$1" value="$2" line
    if [[ "$value" == *"'"* ]]; then
        value="${value//\\/\\\\}"
        value="${value//\"/\\\"}"
        value="${value//\$/\\\$}"
        line="${key}=\"${value}\""
    else
        line="${key}='${value}'"
    fi
    grep -vE "^#?[[:space:]]*${key}=" .env > .env.tmp || true
    printf '%s\n' "$line" >> .env.tmp
    cat .env.tmp > .env
    rm -f .env.tmp
}

ask() { # ask <въпрос> <по подразбиране> -> стойност в $REPLY
    local answer
    read -r -p "$1 [$2]: " answer
    REPLY="${answer:-$2}"
}

IDS=()
for ((n = 1; n <= COUNT; n++)); do
    echo
    echo "=== Кутия $n от $COUNT ==="
    read -r -p "Адрес на кутията (напр. ime@вашия-домейн.com): " ADDRESS
    [[ "$ADDRESS" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]] || { echo "Невалиден адрес. Нищо за тази кутия не е записано."; exit 1; }
    case "$ADDRESS" in
        *@creatiumlab.com) echo "Внимание: това е основният домейн. Писмата до непознати трябва да са от отделен домейн, за да не пострада нормалната поща."
            read -r -p "Продължавате ли? (да/не): " OK; [ "$OK" = "да" ] || { echo "Отказано."; exit 1; } ;;
    esac
    ask "SMTP сървър" "smtp.gmail.com"; HOST="$REPLY"
    ask "Порт" "587"; PORT="$REPLY"
    ask "Шифроване (tls за порт 587, ssl за 465, none)" "$([ "$PORT" = "465" ] && echo ssl || echo tls)"; ENC="$REPLY"
    ask "Име за вход" "$ADDRESS"; USER_NAME="$REPLY"
    read -r -s -p "Парола на приложение за ${USER_NAME} (не се показва): " PASS
    echo
    PASS="${PASS// /}"
    [ -n "$PASS" ] || { echo "Празна парола. Нищо за тази кутия не е записано."; exit 1; }
    ask "Име на подателя в пощата" "Creatium Lab"; FROM_NAME="$REPLY"
    ask "Име за подпис в писмото (истинско име, напр. Борислав)" "Creatium Lab"; SIGNER="$REPLY"
    ask "Най-много писма на ден след загряването" "100"; MAX="$REPLY"
    [[ "$MAX" =~ ^[0-9]+$ ]] || { echo "Дневният максимум трябва да е число."; exit 1; }
    ask "Начало на загряването (ГГГГ-ММ-ДД)" "$(date +%F)"; START="$REPLY"
    [[ "$START" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]] || { echo "Датата трябва да е ГГГГ-ММ-ДД."; exit 1; }

    set_env "OUTREACH_MAIL_${n}_HOST" "$HOST"
    set_env "OUTREACH_MAIL_${n}_PORT" "$PORT"
    set_env "OUTREACH_MAIL_${n}_ENCRYPTION" "$ENC"
    set_env "OUTREACH_MAIL_${n}_USERNAME" "$USER_NAME"
    set_env "OUTREACH_MAIL_${n}_PASSWORD" "$PASS"
    set_env "OUTREACH_MAIL_${n}_FROM_ADDRESS" "$ADDRESS"
    set_env "OUTREACH_MAIL_${n}_FROM_NAME" "$FROM_NAME"
    set_env "OUTREACH_MAIL_${n}_SIGNER" "$SIGNER"
    set_env "OUTREACH_MAIL_${n}_DAILY_MAX" "$MAX"
    set_env "OUTREACH_MAIL_${n}_START_DATE" "$START"
    IDS+=("$n")
    unset PASS
done

LIST="$(IFS=,; echo "${IDS[*]}")"
set_env OUTREACH_MAILBOXES "$LIST"

php artisan config:clear >/dev/null
php artisan config:cache >/dev/null

echo
echo "Готово: кутии ${LIST}. Нищо не е изпратено."
echo "Общият таван на писма на ден остава 20, докато не го вдигнете в админа (Потенциални клиенти, Автопилот, „Писма на ден, общо“)."
echo "Проверка на всяка кутия: php artisan creatium:test-mail ваш@адрес.com --mailer=outreach_1"
