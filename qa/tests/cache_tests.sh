#!/bin/bash
# The response cache of the production image (docker/production/cache.conf) never serves an empty or cut answer.
# Usage: bash qa/tests/cache_tests.sh <image built from this repository's Dockerfile>
# Before 2.40.4 a file Apache served kept a guessed lifetime in the cache; checked again once stale, it came back empty
# to every visitor. This runs the image, makes a file whose cached copy is stale within seconds, and asks for it the
# ways browsers do (whole, part of it, compressed, revalidated) across several expiries.
set -u
image=${1:?image}; port=${CACHE_TEST_PORT:-18391}; name=caligrafy-cache-test-$$
ok=0; bad=0
docker run -d --rm --name $name -p $port:80 -e CACHE=on $image >/dev/null || { echo "FAIL cannot run $image"; exit 1; }
trap 'docker rm -f $name >/dev/null 2>&1' EXIT
for i in $(seq 30); do curl -s -o /dev/null http://localhost:$port/ && break; sleep 1; done
docker exec $name sh -c 'head -c 20000 /dev/urandom | base64 > /var/www/html/public/cache-test.css; touch -d "@$(( $(date +%s) - 10 ))" /var/www/html/public/cache-test.css'
size=$(docker exec $name stat -c %s /var/www/html/public/cache-test.css)
u=http://localhost:$port/public/cache-test.css
for i in $(seq 90); do
  case $((i % 5)) in
    0) out=$(curl -s -o /dev/null -w "%{http_code} %{size_download}" $u); want="200 $size";;
    1) out=$(curl -s -o /dev/null -w "%{http_code} %{size_download}" -H "Range: bytes=2-" $u); want="206 $((size-2))";;
    2) out=$(curl -s -o /dev/null -w "%{http_code} %{size_download}" -H "Cache-Control: max-age=0" $u); want="200 $size";;
    3) out=$(curl -s -o /dev/null -w "%{http_code} %{size_download}" -H "Range: bytes=0-99" $u); want="206 100";;
    4) out=$(curl -s --compressed -o /dev/null -w "%{http_code}" -H "Accept-Encoding: gzip" $u); want="200";;
  esac
  if [ "$out" = "$want" ]; then ok=$((ok+1)); else bad=$((bad+1)); echo "  got [$out], expected [$want] (request $i)"; fi
  sleep 0.3
done
if [ $bad -eq 0 ]; then echo "PASS response cache: $ok answers whole across expiries"; else echo "FAIL response cache: $bad of $((ok+bad)) answers empty or cut"; exit 1; fi
