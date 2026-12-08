<?php
// Save the configured version OUTSIDE the public document root:
// /home3/origamit/.portfolio-private/config.php
// Never upload a configured copy into site/ or commit it.
return [
    'api_key' => '',
    'model' => 'openai/gpt-oss-20b',
    // 'ca_bundle' => '/absolute/path/to/ca-bundle.crt', // Only if required by the runtime.
];
