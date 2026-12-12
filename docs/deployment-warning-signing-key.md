# POP Warning Signing Key

The print warning confirmation flow uses the dedicated environment variable:

```text
PRINT_WARNING_SIGNING_KEY
```

Generate a local value with a cryptographically secure generator:

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copy the generated value to the local, untracked `.env` file. The value must contain at least 64 hexadecimal characters (32 bytes of entropy). Never commit, log, or expose the value.

Every application instance in the same production environment must use the same dedicated key so warning confirmation tokens can be verified consistently. The key is separate from CodeIgniter's global `encryption.key`.

If the key is missing or invalid, warning-required print requests return HTTP 503 with code `print_warning_configuration_unavailable`. Rendering and download-token publication are not attempted. Valid print requests with no warning do not require this key.
