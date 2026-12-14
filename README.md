# Federal University Wukari Security Unit MIS

A database-driven Laravel application for security operations, including visitor, vehicle, incident, Lost and Found, reporting, notification, and audit workflows.

## Local setup

1. Start Apache and MySQL from XAMPP Control Panel, or use SQLite for development.
2. Create a MySQL database named `fuw_security_mis`.
3. Update `.env` with `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=fuw_security_mis`, `DB_USERNAME=root`, and a database password if configured.
4. Run:

```bash
export PATH="/Applications/XAMPP/xamppfiles/bin:$HOME/.local/bin:$PATH"
php artisan migrate:fresh --seed
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=8000
```

## Local demonstration accounts

The seeder creates local demonstration accounts. Do not use these passwords in production.

- Administrator: `admin@fuw.edu.ng` / `FuwSecurity@2026`
- Chief Security Officer: `cso@fuw.edu.ng` / `FuwSecurity@2026`
- Supervisor: `supervisor@fuw.edu.ng` / `FuwSecurity@2026`
- Guard: `guard@fuw.edu.ng` / `FuwSecurity@2026`
- Gatekeeper: `gatekeeper@fuw.edu.ng` / `FuwSecurity@2026`

Create production accounts through Laravel provisioning or Artisan and use a generated password. Never commit production credentials.

## Testing

```bash
php artisan test
php artisan route:list
```

## Security and integrations

Sensitive Lost and Found photographs are stored in Laravel private storage. CCTV functionality manages authorised camera and evidence references only; live DVR/NVR integration requires a separately approved institutional integration.


<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
