FROM nginx:1.30-alpine@sha256:83cc137be6094da4a311e2882a048eb15d463ff06250f4c05dd611d27468bdce
RUN apk upgrade --no-cache && apk info -v zlib
RUN apk del curl nginx-module-xslt
COPY public/ /var/www/html/public/
COPY docker/nginx/production.conf /etc/nginx/nginx.conf
USER 1001:1001
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/
ENTRYPOINT ["sh", "-ec", "ip route | awk '/^default via/ { print \"set_real_ip_from \" $3 \";\" }' > /tmp/proxy.conf; exec nginx -g 'daemon off;'"]
