<?php
// Interactive API documentation (Swagger UI) for doc/openapi.yaml.
// Open without logging in, so the website team (Group 1) can read it too.
// The doc/ folder itself is blocked by .htaccess, so the YAML is passed into the page from here.
$spec = file_get_contents(dirname(__DIR__) . '/doc/openapi.yaml');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riva Motors API documentation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui.css">
    <style>body { margin: 0; } .topbar { display: none; }</style>
</head>
<body>
<div id="docs"></div>
<script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
<script src="https://cdn.jsdelivr.net/npm/js-yaml@4/dist/js-yaml.min.js"></script>
<script>
const spec = jsyaml.load(<?= json_encode($spec, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
SwaggerUIBundle({ spec: spec, dom_id: '#docs', docExpansion: 'none', defaultModelsExpandDepth: 0 });
</script>
</body>
</html>
