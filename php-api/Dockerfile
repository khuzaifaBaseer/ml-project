# Stage 1: lint and unit-test the PHP sources (the build fails if tests fail)
FROM php:8.3-cli AS test
WORKDIR /app
COPY src/ src/
COPY public/ public/
COPY tests/ tests/
RUN for f in src/*.php public/*.php tests/*.php; do php -l "$f"; done \
 && php tests/run_tests.php

# Stage 2: runtime image with Apache, without tests
FROM php:8.3-apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && echo 'FallbackResource /index.php' > /etc/apache2/conf-enabled/fallback.conf
WORKDIR /var/www/html
COPY --from=test /app/src/ src/
COPY --from=test /app/public/ public/
EXPOSE 80
HEALTHCHECK --interval=15s --timeout=3s --retries=5 CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health") === false ? 1 : 0);'
