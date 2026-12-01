# Laravel Agent Directory

## Introduction

This repository holds demo applications built on [Laravel Agent Kit](https://laravel.com/php/docs/agent-kit).

## Demo Applications

Each directory in [`agents`](agents) is a complete, standalone Laravel application with its own `composer.json`, `.env.example`, and configuration, so you can copy a single directory out of this repository and run or deploy it on its own. See [`agents/README.md`](agents/README.md) for what each one does.

To run one, copy its directory, then install and start it:

```sh
cp -r agents/weather ~/Code/weather
cd ~/Code/weather
composer setup
composer dev
```

`composer setup` installs dependencies, creates `.env` from `.env.example`, generates an application key, and migrates the database. The React and Vue web chat demos also install and build their front end. Fill in the API keys listed in `.env.example` before connecting a platform.

A demo never depends on files elsewhere in this repository. The demos do not commit lock files, so a fresh install resolves the latest compatible versions of Agent Kit and its dependencies. When a demo needs a newer Agent Kit or Converse API, raise its constraint in `composer.json` in the same change.

## Contributing

Thank you for considering contributing to the Laravel Agent Directory! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

Please review [our security policy](https://github.com/laravel/agent-directory/security/policy) on how to report security vulnerabilities.

## License

The Laravel Agent Directory is open-sourced software licensed under the MIT license.
