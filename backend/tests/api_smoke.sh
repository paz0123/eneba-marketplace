#!/usr/bin/env bash
# End-to-end API check. Usage: tests/api_smoke.sh http://127.0.0.1:8000
B=${1:-http://127.0.0.1:8000}; fail=0
j() { python3 -c "import sys,json; d=json.load(sys.stdin); print(eval(sys.argv[1]))" "$1"; }
check() { if [ "$2" == "$3" ]; then echo "PASS $1"; else echo "FAIL $1 (got '$2', want '$3')"; fail=1; fi; }
get()  { curl -s "$B$1" "${@:2}"; }
post() { curl -s -X POST "$B$1" -H 'Content-Type: application/json' -d "$2" "${@:3}"; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

check health "$(get /api/health | j "d['status']")" ok
check "store total" "$(get '/api/products?per_page=5' | j "d['total']")" 131
check "filter platform+sort" "$(get '/api/products?platform=Nintendo%20Switch&sort=price_asc&per_page=100' | j "all(i['platform']=='Nintendo Switch' for i in d['items']) and d['items']==sorted(d['items'],key=lambda i:i['price_cents'])")" True
check "filter price" "$(get '/api/products?min_price=10&max_price=20&per_page=100' | j "all(1000<=i['price_cents']<=2000 for i in d['items'])")" True
check "filter region" "$(get '/api/products?region=EUROPE&per_page=100' | j "all('EUROPE' in i['regions'] for i in d['items'])")" True
check "search typo" "$(get '/api/products?q=cyberpnk' | j "d['items'][0]['title']")" "Cyberpunk 2077"
check "search partial" "$(get '/api/products?q=elden' | j "d['items'][0]['title']")" "Elden Ring"
check "search + filter" "$(get '/api/products?q=witcher&platform=Xbox' | j "[i['platform'] for i in d['items']]")" "['Xbox']"
check "suggest" "$(get '/api/search/suggest?q=zeld' | j "d['items'][0]['title'][:14]")" "The Legend of "
check "filters facet" "$(get /api/filters | j "len(d['platforms'])>=5 and d['price_max_cents']>d['price_min_cents']")" True
for blk in banners best-sellers deals new-releases gift-cards; do
  check "home/$blk" "$(get /api/home/$blk | j "len(d['items'])>0")" True; done
check "deals have discount" "$(get /api/home/deals | j "all(i['discount_pct']>0 for i in d['items'])")" True
SLUG=$(get '/api/products?q=elden&platform=Steam' | j "d['items'][0]['slug']")
check "product offers" "$(get /api/products/$SLUG | j "len(d['offers'])>=3 and d['offers']==sorted(d['offers'],key=lambda o:o['price_cents'])")" True
check "product 404" "$(code $B/api/products/nope)" 404
OFFER=$(get /api/products/$SLUG | j "d['offers'][0]['id']")
STOCK=$(get /api/products/$SLUG | j "d['offers'][0]['stock']")

check "protected orders 401" "$(code $B/api/orders)" 401
check "checkout needs auth" "$(code -X POST $B/api/checkout -H 'Content-Type: application/json' -d '{}')" 401
EMAIL="t$RANDOM@example.com"
check "register weak pw 422" "$(code -X POST $B/api/auth/register -H 'Content-Type: application/json' -d '{"name":"Ann","email":"x@y.co","password":"123"}')" 422
TOKEN=$(post /api/auth/register "{\"name\":\"Ann\",\"email\":\"$EMAIL\",\"password\":\"password123\"}" | j "d['token']")
check "register token" "$([ -n "$TOKEN" ] && echo yes)" yes
check "duplicate email 409" "$(code -X POST $B/api/auth/register -H 'Content-Type: application/json' -d "{\"name\":\"Ann\",\"email\":\"$EMAIL\",\"password\":\"password123\"}")" 409
check "bad login 401" "$(code -X POST $B/api/auth/login -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"wrongpass1\"}")" 401
TOKEN=$(post /api/auth/login "{\"email\":\"$EMAIL\",\"password\":\"password123\"}" | j "d['token']")
check "me" "$(get /api/auth/me -H "Authorization: Bearer $TOKEN" | j "d['user']['email']")" "$EMAIL"
check "tampered token 401" "$(code $B/api/auth/me -H "Authorization: Bearer ${TOKEN}x")" 401

check "cart validate" "$(post /api/cart/validate "{\"items\":[{\"offer_id\":$OFFER,\"qty\":2}]}" | j "d['ok'] and d['lines'][0]['subtotal_cents']==2*d['lines'][0]['unit_price_cents']")" True
check "cart too many" "$(post /api/cart/validate "{\"items\":[{\"offer_id\":$OFFER,\"qty\":99}]}" | j "d['lines'][0]['qty']")" 5
CART="{\"items\":[{\"offer_id\":$OFFER,\"qty\":2}]"
check "declined card 402" "$(code -X POST $B/api/checkout -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d "$CART,\"payment\":{\"number\":\"4000 0000 0000 0002\",\"exp\":\"12/30\",\"cvc\":\"123\"}}")" 402
check "stock unchanged after decline" "$(get /api/products/$SLUG | j "d['offers'][0]['stock']==$STOCK")" True
check "bad card 422" "$(code -X POST $B/api/checkout -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d "$CART,\"payment\":{\"number\":\"1234\",\"exp\":\"12/30\",\"cvc\":\"123\"}}")" 422
check "stock unchanged after bad card" "$(get /api/products/$SLUG | j "d['offers'][0]['stock']==$STOCK")" True
ORDER=$(post /api/checkout "$CART,\"payment\":{\"number\":\"4242 4242 4242 4242\",\"exp\":\"12/30\",\"cvc\":\"123\",\"name\":\"Ann\"}}" -H "Authorization: Bearer $TOKEN")
check "paid: 2 unique keys" "$(echo "$ORDER" | j "len({i['key'] for i in d['order']['items']})==2 and d['order']['status']=='paid'")" True
OID=$(echo "$ORDER" | j "d['order']['id']")
check "stock decreased by 2" "$(get /api/products/$SLUG | j "[o['stock'] for o in d['offers'] if o['id']==$OFFER]==[$STOCK-2] or all(o['id']!=$OFFER for o in d['offers'])")" True
check "order history" "$(get /api/orders -H "Authorization: Bearer $TOKEN" | j "d['items'][0]['id']==$OID")" True
check "order detail" "$(get /api/orders/$OID -H "Authorization: Bearer $TOKEN" | j "len(d['order']['items'])")" 2
T2=$(post /api/auth/register "{\"name\":\"Bob\",\"email\":\"b$RANDOM@example.com\",\"password\":\"password123\"}" | j "d['token']")
check "other user cannot read order" "$(code $B/api/orders/$OID -H "Authorization: Bearer $T2")" 404
# sell out an offer completely, then try to buy it
LAST=$(get /api/products/$SLUG | j "d['offers'][0]['id']"); LS=$(get /api/products/$SLUG | j "d['offers'][0]['stock']")
for i in $(seq 1 $(( (LS+4)/5 ))); do post /api/checkout "{\"items\":[{\"offer_id\":$LAST,\"qty\":$(( LS>5?5:LS ))}],\"payment\":{\"number\":\"4242424242424242\",\"exp\":\"12/30\",\"cvc\":\"123\"}}" -H "Authorization: Bearer $TOKEN" >/dev/null; LS=$((LS-5)); done
check "sold out -> 409" "$(code -X POST $B/api/checkout -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d "{\"items\":[{\"offer_id\":$LAST,\"qty\":1}],\"payment\":{\"number\":\"4242424242424242\",\"exp\":\"12/30\",\"cvc\":\"123\"}}")" 409
check "CORS preflight" "$(code -X OPTIONS $B/api/checkout)" 204
check "unknown route 404" "$(code $B/api/nope)" 404
exit $fail
