#!/usr/bin/env bash
# Tests for Max Store, run over HTTP against a throwaway WordPress with WooCommerce.
# Usage: bash tests/run.sh <base-url>        (see tests/README.md for how to start the site)
# Prints PASS or FAIL for each case and ends with the counts; exit 1 if any failed.
U="${1:?usage: run.sh <base-url>}"; AJAX="$U/wp-admin/admin-ajax.php"; T="$U/wp-json/mstest/v1"
W="$(mktemp -d)"; trap 'rm -rf "$W"' EXIT
curl -s -o /dev/null -m 120 "$U/"   # Playground redirects a new site's very first request
RUN="$(date +%s)"; PW="Vendor-Pass-${RUN}"   # a throwaway password for throwaway accounts
pass=0; fail=0; failed=(); known=0
ok()   { pass=$((pass+1)); echo "PASS  $1"; }
# open_issue <name> <got> <wanted>: a known, open issue. It is reported and does not fail the run.
# When you fix one, it prints FIXED: turn that line into a check() and move the entry in docs/KNOWN-ISSUES.md.
open_issue(){ if [ "$2" = "$3" ]; then echo "FIXED $1   (make this a check)"; else known=$((known+1)); echo "OPEN  $1   [wanted $3, got $2]"; fi; }
no()   { fail=$((fail+1)); failed+=("$1"); echo "FAIL  $1   [$2]"; }
check(){ if [ "$2" = "$3" ]; then ok "$1"; else no "$1" "wanted $3, got $2"; fi; }
jq_()  { python3 -I -c "import sys,json; d=json.load(sys.stdin); print($1)" 2>/dev/null; }
state(){ curl -s -m 120 "$T/state"; }
mk()   { curl -s -m 120 -X POST -H 'Content-Type: application/json' -d "$2" "$T/$1"; }
# need <what> <id>: stop at once if a setup step did not give a number, so that no check passes on nothing.
need() { case "$2" in ''|*[!0-9]*) echo "SETUP FAILED: no $1 (got '$2'). On a site that has run these tests many times, known issue 4 can cause this; start a fresh site."; exit 2;; esac; }

# register <who> <store name>: fills the public registration form; the cookie jar is then signed in as the new owner.
register(){ local jar="$W/$1.jar" n
  n=$(curl -s -m 120 -c "$jar" -b "$jar" "$U/vendor-register/" | grep -o 'name="max_store_register_nonce" value="[a-f0-9]*"' | grep -o '[a-f0-9]\{10\}')
  curl -s -m 120 -o /dev/null -c "$jar" -b "$jar" -X POST "$U/vendor-register/" --data-urlencode "max_store_register_nonce=$n" \
    --data-urlencode "vendor_email=$1-$RUN@example.org" --data-urlencode "vendor_store_name=$2" --data-urlencode "vendor_password=$PW" --data-urlencode 'max_store_submit_register=1'; }
# login <who> <email>: signs in through wp-login.php.
login(){ curl -s -m 120 -o /dev/null -c "$W/$1.jar" -b "$W/$1.jar" -X POST "$U/wp-login.php" --data-urlencode "log=$2" --data-urlencode "pwd=$PW" --data-urlencode 'wp-submit=Log In'; }
# nonce <who>: the portal's nonce for that signed-in user.
nonce(){ curl -s -m 120 -c "$W/$1.jar" -b "$W/$1.jar" "$U/store-portal/" | tee "$W/$1.portal.html" | grep -o '"nonce":"[a-f0-9]*"' | head -1 | grep -o '[a-f0-9]\{10\}'; }
# call <who> <action> [field=value ...]: a portal action as that user; prints the JSON answer.
call(){ local who="$1" action="$2"; shift 2; local args=(); for f in "$@"; do args+=(--data-urlencode "$f"); done
  curl -s -m 120 -c "$W/$who.jar" -b "$W/$who.jar" -X POST "$AJAX" --data-urlencode "action=$action" --data-urlencode "nonce=${NONCE[$who]}" "${args[@]}"; }
answer(){ jq_ '("ok " if d["success"] else "refused ") + (d["data"] if isinstance(d["data"], str) else "data")'; }
uid()  { state | jq_ "[u['id'] for u in d['users'] if u['login']=='$1'][0]"; }
has_user(){ state | jq_ "any(u['id']==$1 for u in d['users'])"; }
order_status(){ state | jq_ "[o['status'] for o in d['orders'] if o['id']==$1][0]"; }
declare -A NONCE

# --- two vendors register; each gets a store that waits for approval
register a "Alpha Store $RUN"; register b "Beta Store $RUN"
NONCE[a]=$(nonce a); NONCE[b]=$(nonce b)
SA=$(state | jq_ "[s['id'] for s in d['stores'] if s['slug']=='alpha-store-$RUN'][0]")
SB=$(state | jq_ "[s['id'] for s in d['stores'] if s['slug']=='beta-store-$RUN'][0]")
need "store for the first vendor" "$SA"; need "store for the second vendor" "$SB"
check "registration creates a store that waits for approval" "$(state | jq_ "[s['status'] for s in d['stores'] if s['id']==$SA][0]")" "pending"
check "the new owner reaches the portal" "$(grep -c 'x-data="MaxStorePortal()"' "$W/a.portal.html")" "1"
check "the portal no longer says payouts are automatic" "$(grep -c -i 'automatic payouts enabled\|processed automatically' "$W/a.portal.html")" "0"
check "  and says plainly that payouts are not built" "$(grep -o 'Payouts are not built' "$W/a.portal.html" | wc -l | tr -d ' ')" "3"
check "the dashboard answers" "$(call a max_store_get_dashboard | jq_ 'd["success"]')" "True"

# --- who may call the portal's actions
check "a signed-out caller is turned away" "$(curl -s -m 120 -o /dev/null -w '%{http_code}' -X POST "$AJAX" --data-urlencode 'action=max_store_get_team')" "400"
check "a call without the portal's nonce is refused" "$(curl -s -m 120 -o /dev/null -w '%{http_code}' -c "$W/a.jar" -b "$W/a.jar" -X POST "$AJAX" --data-urlencode 'action=max_store_get_team' --data-urlencode 'nonce=0000000000')" "403"

# --- team: an owner adds a manager, and can remove only a manager of the same store
check "an owner adds a manager" "$(call a max_store_create_team "name=Alpha Manager" "email=am-$RUN@example.org" "password=$PW" | answer)" "ok Added"
check "  and a second one" "$(call a max_store_create_team "name=Alpha Manager Two" "email=am2-$RUN@example.org" "password=$PW" | answer)" "ok Added"
call b max_store_create_team "name=Beta Manager" "email=bm-$RUN@example.org" "password=$PW" >/dev/null
AM=$(uid "am-$RUN@example.org"); AM2=$(uid "am2-$RUN@example.org"); BM=$(uid "bm-$RUN@example.org"); OB=$(uid "b-$RUN@example.org")
OUT=$(mk make-user "{\"login\":\"outsider$RUN\",\"role\":\"editor\",\"post\":\"Outsider Post $RUN\"}" | jq_ 'd["id"]')
MIX=$(mk make-user "{\"login\":\"mixed$RUN\",\"role\":\"max_store_manager\",\"extra_role\":\"editor\",\"store\":$SA}" | jq_ 'd["id"]')
need "first manager" "$AM"; need "second manager" "$AM2"; need "other store's manager" "$BM"; need "other store's owner" "$OB"; need "outside user" "$OUT"; need "manager with a second role" "$MIX"

check "an owner cannot remove a user who is outside every store" "$(call a max_store_delete_team "user_id=$OUT" | answer)" "refused Error"
check "  and that user is still there" "$(has_user "$OUT")" "True"
check "  with their post" "$(state | jq_ "any(p['title']=='Outsider Post $RUN' for p in d['posts'])")" "True"
check "an owner cannot remove the site administrator" "$(call a max_store_delete_team "user_id=1" | answer)" "refused Error"
check "  and the administrator is still there" "$(has_user 1)" "True"
check "an owner cannot remove another store's manager" "$(call a max_store_delete_team "user_id=$BM" | answer)" "refused Error"
check "  and that manager is still there" "$(has_user "$BM")" "True"
check "an owner cannot remove another store's owner" "$(call a max_store_delete_team "user_id=$OB" | answer)" "refused Error"
check "an owner cannot remove a manager who also holds another role" "$(call a max_store_delete_team "user_id=$MIX" | answer)" "refused Error"
check "  and that user is still there" "$(has_user "$MIX")" "True"
check "an owner removes a manager of their own store" "$(call a max_store_delete_team "user_id=$AM" | answer)" "ok Removed"
check "  and that manager is gone" "$(has_user "$AM")" "False"

login am2 "am2-$RUN@example.org"; NONCE[am2]=$(nonce am2)
check "a manager reaches the portal" "$(grep -c 'x-data="MaxStorePortal()"' "$W/am2.portal.html")" "1"
check "a manager cannot list or change the team" "$(call am2 max_store_get_team | answer)" "refused Unauthorized"
check "  nor remove anyone" "$(call am2 max_store_delete_team "user_id=$BM" | answer)" "refused Unauthorized"

# --- products: a vendor changes only products of their own store
check "a vendor creates a product" "$(call a max_store_create_product "name=Alpha Product $RUN" "desc=x" "price=12.50" "stock=7" | answer)" "ok Product Created"
PA=$(state | jq_ "[p['id'] for p in d['products'] if p['title']=='Alpha Product $RUN'][0]")
PLAT=$(mk make-product "{\"name\":\"Unowned Product $RUN\"}" | jq_ 'd["id"]')
call b max_store_create_product "name=Beta Product $RUN" "desc=x" "price=3" "stock=2" >/dev/null
PB=$(state | jq_ "[p['id'] for p in d['products'] if p['title']=='Beta Product $RUN'][0]")
need "first vendor's product" "$PA"; need "product of no store" "$PLAT"; need "second vendor's product" "$PB"
check "  and it belongs to their store" "$(state | jq_ "[p['stores'] for p in d['products'] if p['id']==$PA][0]")" "['alpha-store-$RUN']"
check "another vendor cannot change it" "$(call b max_store_save_product "product_id=$PA" "name=Taken" "price=1" "stock=1" | answer)" "refused Access Denied"
check "  nor delete it" "$(call b max_store_delete_product "product_id=$PA" | answer)" "refused Access Denied"
check "a vendor cannot change a product that belongs to no store" "$(call a max_store_save_product "product_id=$PLAT" "name=Taken" "price=1" "stock=1" | answer)" "refused Access Denied"

# --- orders: a vendor changes only orders of their own store, and only to the statuses the portal offers
O0=$(mk make-order "{\"product\":$PLAT}" | jq_ 'd["id"]')
OA=$(mk make-order "{\"product\":$PA,\"store\":$SA}" | jq_ 'd["id"]')
OBX=$(mk make-order "{\"product\":$PA,\"store\":$SB}" | jq_ 'd["id"]')
need "order of no store" "$O0"; need "order of the first store" "$OA"; need "order of the second store" "$OBX"
check "a vendor's order list holds their own store's orders and no others" "$(call a max_store_get_orders | jq_ '[int(r["id"]) for r in d["data"]["rows"]]')" "[$OA]"
check "  and the other vendor's list holds only theirs" "$(call b max_store_get_orders | jq_ '[int(r["id"]) for r in d["data"]["rows"]]')" "[$OBX]"
check "a vendor cannot change an order that belongs to no store" "$(call a max_store_update_order "order_id=$O0" "status=cancelled" | answer)" "refused Access Denied"
check "  and it keeps its status" "$(order_status "$O0")" "processing"
check "a vendor cannot change another store's order" "$(call a max_store_update_order "order_id=$OBX" "status=cancelled" | answer)" "refused Access Denied"
check "  and it keeps its status" "$(order_status "$OBX")" "processing"
check "a vendor cannot set a status the portal does not offer" "$(call a max_store_update_order "order_id=$OA" "status=refunded" | answer)" "refused Invalid status"
check "a vendor updates an order of their own store" "$(call a max_store_update_order "order_id=$OA" "status=completed" | answer)" "ok Updated"
check "  and it has the new status" "$(order_status "$OA")" "completed"
check "a manager updates an order of their store too" "$(call am2 max_store_update_order "order_id=$OA" "status=on-hold" | answer)" "ok Updated"
check "a missing order gives a plain refusal" "$(call a max_store_update_order "order_id=99999999" "status=completed" | answer)" "refused Access Denied"

# --- known open issues (docs/KNOWN-ISSUES.md), each seen by running. They do not fail the run.
# Note for issue 1: the stores in this script are never approved. When approval is enforced,
# the setup above has to approve them first.
echo
register d "Delta Store $RUN"; NONCE[d]=$(nonce d)
open_issue "issue 1: a store waiting for approval cannot publish a product" "$(call d max_store_create_product "name=Delta Product $RUN" "desc=x" "price=5" "stock=1" | answer | cut -d' ' -f1)" "refused"
an=$(curl -s -m 120 -c "$W/b.jar" -b "$W/b.jar" "$U/my-account/edit-account/" | grep -o 'name="save-account-details-nonce" value="[a-f0-9]*"' | grep -o '[a-f0-9]\{10\}')
if [ -z "$an" ]; then echo "SKIP  issue 3: the account form could not be opened, so nothing was tried"; else
curl -s -m 120 -o /dev/null -c "$W/b.jar" -b "$W/b.jar" -X POST "$U/my-account/edit-account/" --data-urlencode "save-account-details-nonce=$an" --data-urlencode 'action=save_account_details' \
  --data-urlencode 'account_first_name=Beta' --data-urlencode 'account_last_name=Owner' --data-urlencode 'account_display_name=Beta Owner' --data-urlencode "account_email=b-$RUN@example.org" \
  --data-urlencode "max_store_name=Beta Store $RUN" --data-urlencode 'store_status=active' --data-urlencode 'stripe_user_id=acct_made_up'
open_issue "issue 3: a vendor cannot approve their own store from the account form" "$(state | jq_ "[s['status'] for s in d['stores'] if s['id']==$SB][0]")" "pending"
open_issue "issue 3: nor set a Stripe account id by hand" "$(state | jq_ "[s['stripe'] for s in d['stores'] if s['id']==$SB][0] == ''")" "True"
fi
call a max_store_save_product "product_id=$PA" "name=Alpha Product $RUN" "price=" "stock=" >/dev/null
open_issue "issue 9: an empty store price is kept as empty, not as zero" "$(state | jq_ "[r['custom_price'] for r in d['inv'] if int(r['store_id'])==$SA and int(r['product_id'])==$PA][0]")" "None"
open_issue "issue 13: a vendor's product list holds only their own store's products" "$(call a max_store_get_products | jq_ "any(int(r['id'])==$PB for r in d['data']['rows'])")" "False"

echo; echo "passed $pass, failed $fail, known open issues $known"
for f in "${failed[@]}"; do echo "  failed: $f"; done
[ "$fail" -eq 0 ]
