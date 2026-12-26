FROM mysql:8.4@sha256:40cbe63f35f4ebcf8261d4bf3eceabce8a7d0043fef38b36315206a0c91a60ea AS patched
# The non-root entrypoint uses mysql and mysqldump directly, without MySQL Shell or gosu.
RUN set -eu; \
    microdnf remove -y mysql-shell; \
    arch="$(rpm --eval '%{_arch}')"; \
    repo="https://yum.oracle.com/repo/OracleLinux/OL9/baseos/latest/$arch/getPackage"; \
    for package in shadow-utils-4.9-17.el9_9.1 sqlite-libs-3.34.1-13.el9_9; do \
        curl -fsSL --retry 3 "$repo/$package.$arch.rpm" -o "/tmp/$package.rpm"; \
    done; \
    rpmkeys --checksig /tmp/*.rpm; \
    rpm -U /tmp/*.rpm; \
    rm /tmp/*.rpm /usr/local/bin/gosu; \
    mysql --version; mysqldump --version

# Keep the removed binaries out of the published image layers.
FROM scratch
COPY --from=patched / /
ENV MYSQL_MAJOR=8.4 MYSQL_VERSION=8.4.13.1-1.el9
USER 999:999
VOLUME /var/lib/mysql
EXPOSE 3306 33060
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["mysqld"]
