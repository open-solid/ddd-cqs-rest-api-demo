<?php

/**
 * The Swagger UI page of the api context. It replaces the template of OpenApiBundle
 * (vendor/open-solid/open-api-bundle/templates/openapi_ui.html.php): context/api/config/services.yaml
 * gives it to the controller of the bundle.
 *
 * The one difference is the request interceptor, which asks for JSON. Swagger UI sends
 * "Accept: *\/*" for a response with the application/json media type, although the OpenAPI
 * document declares that media type. The API then gives an HTML page for an error.
 *
 * @var string                $url               the URL of the OpenAPI document
 * @var string                $validation_errors the validation errors of the document, or an empty string
 * @var string                $audience          the audience of the document
 * @var array<string, string> $audiences         the links to the documents of all the audiences
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@latest/swagger-ui.min.css"/>
    <style>
        body {
            background-color: white;
        }
    </style>
    <title>Swagger API Doc</title>
</head>
<body>
<?php if ('' !== $validation_errors) { ?>
    <div class="swagger-ui">
        <div class="wrapper">
            <div class="block col-12 block-desktop col-12-desktop">
                <section class="errors-wrapper" style="margin-left: 0; margin-right: 0">
                    <div class="error">
                        <h4 class="errors__title">Validation error</h4>
                    </div>
                    <div class="no-margin">
                        <div class="errors">
                            <div class="error-wrapper">
                                <pre class="message thrown"><?= htmlspecialchars($validation_errors, \ENT_QUOTES) ?></pre>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
<?php } ?>
<?php if ([] !== $audiences) { ?>
    <div class="swagger-ui">
        <div class="wrapper">
            <nav class="audiences" style="padding-top: 20px">
                <?php foreach ($audiences as $name => $link) { ?>
                    <a class="link" href="<?= htmlspecialchars($link, \ENT_QUOTES) ?>" style="margin-right: 16px;<?= $name === $audience ? ' font-weight: bold' : '' ?>"><?= htmlspecialchars($name, \ENT_QUOTES) ?></a>
                <?php } ?>
            </nav>
        </div>
    </div>
<?php } ?>
<div id="swagger-ui"></div>
<script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@latest/swagger-ui-bundle.min.js"></script>
<script>
    window.onload = () => {
        window.ui = SwaggerUIBundle({
            url: '<?= $url ?>',
            dom_id: '#swagger-ui',
            // Ask for JSON when Swagger UI asks for any media type. The request for the OpenAPI
            // document (loadSpec) and a media type that the user selects stay as they are.
            requestInterceptor: (request) => {
                if (!request.loadSpec && '*/*' === (request.headers.accept ?? '*/*')) {
                    request.headers.accept = 'application/json';
                }

                return request;
            },
        });
    };
</script>
</body>
</html>
