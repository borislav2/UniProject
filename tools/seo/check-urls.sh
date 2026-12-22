#!/usr/bin/env bash
# Отделна HTTP проверка на адреси (SEO фаза 2, 21.12.2026). Нищо не пише и не праща никъде, само чете публични отговори.
# Употреба  tools/seo/check-urls.sh urls.txt [https://creatiumlab.com]
# urls.txt е един адрес на ред (празни редове и # се пропускат). За всеки адрес показва веригата от статуси, крайния адрес,
# canonical, noindex (мета или заглавка), дали адресът и основният му HTML адрес са в sitemap и за .md заглавката Link.
# Не доказва включване в индекса на Google. За това е URL Inspection в Search Console.
set -euo pipefail
LIST="${1:?файл с адреси}"; SITE="${2:-https://creatiumlab.com}"
SM=$(curl -s "$SITE/sitemap.xml")
while IFS= read -r URL; do
  [[ -z "$URL" || "$URL" == \#* ]] && continue
  CHAIN=""; CUR="$URL"
  for _ in 1 2 3 4 5; do
    OUT=$(curl -s -o /tmp/chk.body -D /tmp/chk.hdr -w '%{http_code} %{redirect_url}' "$CUR"); CODE="${OUT%% *}"; NEXT="${OUT#* }"
    CHAIN="$CHAIN$CODE "
    [[ "$CODE" =~ ^30[1278]$ && -n "$NEXT" ]] && CUR="$NEXT" || break
  done
  HDR=$(tr -d '\r' < /tmp/chk.hdr)
  CAN=$(grep -oE 'rel="canonical" href="[^"]*"' /tmp/chk.body | head -1 | sed 's/.*href="//; s/"$//' || true)
  NOI="не"; { grep -qiE '<meta name="robots" content="[^"]*noindex' /tmp/chk.body || echo "$HDR" | grep -qi '^x-robots-tag:.*noindex'; } && NOI="да"
  BASE="${URL%.md}"; BASE="${BASE/\/\/www./\/\/}"
  grep -qF "<loc>${URL/\/\/www./\/\/}</loc>" <<<"$SM" && INS="да" || INS="не"
  grep -qF "<loc>$BASE</loc>" <<<"$SM" && BIN="да" || BIN="не"
  LINK=$(echo "$HDR" | awk 'tolower($1)=="link:"{print $2}' | head -1)
  printf '%s\n  статуси: %s| краен: %s\n  canonical: %s | самоссочен: %s | noindex: %s | в sitemap: %s | основен в sitemap: %s%s\n' \
    "$URL" "$CHAIN" "$CUR" "${CAN:--}" "$([[ "$CAN" == "$CUR" ]] && echo да || echo не)" "$NOI" "$INS" "$BIN" "${LINK:+ | Link: $LINK}"
done < "$LIST"
