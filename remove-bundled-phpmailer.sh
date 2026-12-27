#!/bin/sh
set -eu
cd "$(dirname "$0")"
php -r 'require "../../vendor/autoload.php"; if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) exit(1); echo "Composer PHPMailer: OK\n";'
git rm -r -- src/Mailer/Full/_PHPMailer_6.0.5_geq5.5 src/Mailer/Full/_PHPMailer_6.0.5_lt5.5
