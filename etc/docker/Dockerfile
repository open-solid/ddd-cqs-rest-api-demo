# The app image: the FrankenPHP image plus the tools for development.
# The "frankenphp" build context is the image of the frankenphp service in compose.yaml.
FROM frankenphp

# mbstring: PHPUnit needs it. zip: Composer extracts the packages with it.
RUN install-php-extensions mbstring zip @composer

ENV COMPOSER_ALLOW_SUPERUSER=1
