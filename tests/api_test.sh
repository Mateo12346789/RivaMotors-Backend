#!/bin/bash
# Smoke test for the JSON routes. Needs MAMP running, curl and jq.
# Run from the project folder: bash tests/api_test.sh
# Note: it adds a test car, addition, user and sale to your local database.

BASE=${BASE:-http://localhost:8888/BackendTeam/index.php}
JAR=$(mktemp)
FAILED=0

# request METHOD ROUTE [curl args...] -> prints body, saves status in $STATUS
request() {
    local method=$1 route=$2; shift 2
    BODY=$(curl -s -b "$JAR" -c "$JAR" -X "$method" -w '\n%{http_code}' "$BASE?route=$route" "$@")
    STATUS=$(tail -n1 <<< "$BODY")
    BODY=$(sed '$d' <<< "$BODY")
}

expect() { # expect STATUS "description"
    if [ "$STATUS" == "$1" ]; then echo "ok   $2"; else echo "FAIL $2: expected $1, got $STATUS: $BODY"; FAILED=1; fi
}

login() {
    rm -f "$JAR"
    curl -s -c "$JAR" -o /dev/null -d "email=$1" -d "password=$2" "$BASE?route=login"
}

json() { jq -r "$1" <<< "$BODY"; }

request GET cars;                                   expect 401 "not logged in can't see cars"
request GET nope;                                   expect 404 "unknown route"

login admin@admin.com 123456
request POST addition/create -H 'Content-Type: application/json' -d '{"name":"Test winter tires","price":"499.99"}'
expect 201 "admin creates addition"
ADDITION_ID=$(json .data.id)
request POST addition/create -d 'name=No price';    expect 422 "addition without price"

login salesman@salesman.com 123456
CAR='{"brand":"TestBrand","model":"T1","production_year":2020,"mileage":15000,"transmission":"manual","is_used":true,
      "car_category":"sedan","engine_type":"diesel","price":"20000.50","description":"Test car"}'
request POST car/create -H 'Content-Type: application/json' -d "$CAR"
expect 201 "salesman creates car"
CAR_ID=$(json .data.id)
CAR_SLUG=$(json .data.slug)
request POST "car/update&id=$CAR_ID" -H 'Content-Type: application/json' -d "${CAR/\"Test car\"/\"Test car\",\"equipment\":[\"Lane assist\"],\"colour\":\"Silver\",\"previous_owners\":1}"
expect 200 "salesman updates API metadata"
request POST "car/update&id=$CAR_ID" -H 'Content-Type: application/json' -d "$CAR"
expect 200 "existing update payload still works"
[ "$(json .data.equipment)" == '["Lane assist"]' ] && echo "ok   omitted equipment is preserved" || { echo "FAIL equipment preservation"; FAILED=1; }
[ "$(json .data.colour)" == "Silver" ] && echo "ok   omitted colour is preserved" || { echo "FAIL colour preservation"; FAILED=1; }
[ "$(json .data.slug)" == "$CAR_SLUG" ] && echo "ok   slug is stable" || { echo "FAIL stable slug"; FAILED=1; }
request POST "car/update&id=$CAR_ID" -H 'Content-Type: application/json' -d "${CAR/\"Test car\"/\"Test car\",\"equipment\":\"bad\"}"
expect 422 "equipment must be an array"
request POST car/create -H 'Content-Type: application/json' -d '{"brand":"X"}'
expect 422 "car with missing fields"
request POST car/create -H 'Content-Type: application/json' -d "${CAR/15000/-5}"
expect 422 "car with negative mileage"
request GET car/create;                             expect 405 "car/create with GET"
request POST "car/additions&id=$CAR_ID" -H 'Content-Type: application/json' -d "{\"addition_ids\":[$ADDITION_ID]}"
expect 200 "salesman sets car additions"

IMAGE=$(mktemp).png
base64 -d <<< 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=' > "$IMAGE"
request POST "car/image/upload&id=$CAR_ID" -F "image=@$IMAGE"
expect 201 "upload car image"
[ "$(json '.data[0].is_primary')" == "1" ] && echo "ok   first image is primary" || { echo "FAIL first image is primary"; FAILED=1; }
request POST "car/image/upload&id=$CAR_ID" -F "image=@tests/api_test.sh"
expect 422 "upload a non-image"

login guest@guest.com 123456
request GET "cars&brand=TestBrand";                 expect 200 "guest lists cars"
request GET "car&id=$CAR_ID";                       expect 200 "guest sees car detail"
[ "$(json '.data.additions | length')" == "1" ] && echo "ok   car detail has its addition" || { echo "FAIL car detail additions"; FAILED=1; }
request POST car/create -d 'brand=X';               expect 403 "guest can't create cars"
request POST sale/create -d "car_id=$CAR_ID";       expect 403 "guest can't buy"

EMAIL="buyer$RANDOM$RANDOM@test.com"
curl -s -o /dev/null -d first_name=Test -d last_name=Buyer -d "email=$EMAIL" -d password=123456 "$BASE?route=register"
login "$EMAIL" 123456
request POST "favorite/add&id=$CAR_ID";             expect 201 "user adds favorite"
request GET favorites;                              expect 200 "user lists favorites"
request POST "car/update&id=$CAR_ID" -d 'brand=X';  expect 403 "user can't edit cars"
request POST sale/create -H 'Content-Type: application/json' -d "{\"car_id\":$CAR_ID,\"addition_ids\":[999999]}"
expect 422 "buy with addition the car doesn't have"
request POST sale/create -H 'Content-Type: application/json' -d "{\"car_id\":$CAR_ID,\"addition_ids\":[$ADDITION_ID]}"
expect 201 "user buys car with addition"
SALE_ID=$(json .data.id)
[ "$(json .data.total_price)" == "20500.49" ] && echo "ok   total = car + addition" || { echo "FAIL total: $(json .data.total_price)"; FAILED=1; }
request POST sale/create -d "car_id=$CAR_ID";       expect 409 "can't buy a reserved car"
request GET sales;                                  expect 200 "user lists own purchases"

login salesman@salesman.com 123456
request POST "sale/complete&id=$SALE_ID";           expect 200 "salesman completes sale"
[ "$(json .data.payment_status)" == "paid" ] && echo "ok   sale is paid" || { echo "FAIL payment_status"; FAILED=1; }
request GET "car&id=$CAR_ID"
[ "$(json .data.status)" == "sold" ] && echo "ok   car is sold" || { echo "FAIL car status: $(json .data.status)"; FAILED=1; }
request POST "sale/cancel&id=$SALE_ID";             expect 409 "can't cancel a completed sale"
request POST "car/delete&id=$CAR_ID";               expect 409 "can't delete a car that has a sale"

login admin@admin.com 123456
request GET users;                                  expect 200 "admin lists users"
request POST "user/role&id=1" -d role=king;         expect 422 "invalid role"

rm -f "$JAR" "$IMAGE"
[ $FAILED == 0 ] && echo "ALL PASSED" || { echo "SOME TESTS FAILED"; exit 1; }
