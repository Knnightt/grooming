# API and JWT Configuration

This document outlines the changes made to expose a simple REST API for `User` and `Pet` entities and to secure it with JWT tokens using **LexikJWTAuthenticationBundle**.

## 1. Install JWT Bundle

```bash
# run from project root
composer require lexik/jwt-authentication-bundle --ignore-platform-req=ext-sodium
```

> If your PHP installation does not have the sodium extension enabled, install it or use `--ignore-platform-req=ext-sodium` as above. You may also need to generate the keypair manually with OpenSSL (see section below).

The recipe creates `config/packages/lexik_jwt_authentication.yaml` and adds placeholder variables to `.env`.

## 2. Generate key pair

Create a directory for the keys and either use the provided console command or OpenSSL directly:

```bash
mkdir config/jwt
# with Symfony command
php bin/console lexik:jwt:generate-keypair --overwrite

# or if openssl is available
openssl genpkey -out config/jwt/private.pem -algorithm rsa -pkeyopt rsa_keygen_bits:4096 -pass pass:"$JWT_PASSPHRASE"
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout -passin pass:"$JWT_PASSPHRASE"
```

Adjust these values in `.env.local`:

```dotenv
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=your‑random‑passphrase
```

> **Note:** The recipe already set sample variables, but you should change the passphrase and secure the files.

## 3. Security configuration

`config/packages/security.yaml` was updated:

* new `api` firewall that handles `/api` routes, uses `json_login` for authentication, and the `jwt` listener for stateless token checks.
* access control rule to allow `ROLE_USER` on `^/api` paths.

Example snippet:

```yaml
firewalls:
    api:
        pattern:   ^/api
        stateless: true
        provider: app_user_provider
        json_login:
            check_path: /api/login_check
            username_path: email
            password_path: password
            success_handler: lexik_jwt_authentication.handler.authentication_success
            failure_handler: lexik_jwt_authentication.handler.authentication_failure
        jwt: ~
```

## 4. Entity serialization

Added `Symfony\Component\Serializer\Annotation\Groups` to entities and marked the public fields.  Example for `User`:

```php
#[Groups(["user:read"])]
private ?int $id = null;
```

Similarly a `pet:read` group was added to the `Pet` entity (and nested `owner` relation).

## 5. API Controllers

New controllers under `src/Controller/Api/` expose basic list/show actions for users and pets:

* `GET /api/login_check` (JSON POST email/password) returns `{ "token": "..." }`
* `GET /api/users` and `GET /api/users/{id}`
* `GET /api/pets` and `GET /api/pets/{id}`

Each route requires `ROLE_USER` (a logged‑in user with a valid JWT) and returns JSON using serializer groups.

Additional entities can be added similarly by creating a repository-backed controller and copying the pattern.

## 6. Testing (optional)

An example PHPUnit functional test (`tests/Api/UserApiTest.php`) demonstrates
a login and fetching the user list.  It loads the fixtures manually.  To run

```bash
php bin/phpunit tests/Api/UserApiTest.php
```

> Your test environment must be configured with a working database connection.  The current project uses MySQL; you may switch to SQLite for testing by setting `DATABASE_URL="sqlite:///%kernel.project_dir%/var/test.db"` in `.env.test`.

## 7. Notes for clients

1. **Authenticate:**  POST `{ "email": "customer1@gmail.com", "password": "customer123" }` to `/api/login_check`.
2. **Use token:**  Send `Authorization: Bearer <token>` header on subsequent requests.
3. **Available resources:**  `/api/users`, `/api/pets`, etc.  Expand as needed.

## 8. Next steps

* Add write endpoints (POST/PUT/DELETE) with additional access controls.
* Protect sensitive fields, add more serialization groups e.g. `user:write`.
* Consider adding CORS configuration if the API will be consumed by a web frontend.
* Enable sodium extension in production for full security compliance.

---

This setup gives a lightweight authenticated JSON API for basic users using JWT tokens.  Adjust and extend according to your data model and authorization rules.