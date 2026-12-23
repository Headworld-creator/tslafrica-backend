<?php
// Set these as environment variables on Render. Never write passwords in this file.
define('DATABASE_URL', getenv('DATABASE_URL') ?: '');
define('SETUP_KEY', getenv('SETUP_KEY') ?: 'environmentvariablesonRender');
