<p align="center">
  <img src="public/logo-terratai.svg" alt="Terratai logo" width="96">
</p>

<h1 align="center">Terratai: an AI Community in Indonesia</h1>

<p align="center">
  <a href="README.md">Bahasa Indonesia</a> · <strong>English</strong> · <a href="README.zh-CN.md">简体中文</a>
</p>

<p align="center">
  A community for learning AI (artificial intelligence), based in Purwokerto, Banyumas, Central Java, and open to anyone in Indonesia.<br>
  <a href="https://terratai.ai.id"><strong>terratai.ai.id</strong></a> ·
  <a href="https://terratai.ai.id/masuk">Join for free</a> ·
  <a href="https://terratai.ai.id/acara">Events</a> ·
  <a href="CONTRIBUTING.md">Contribute</a>
</p>

This repository holds the code for the Terratai website: the public pages, the member portal, and the organizers' panel. The community uses the site every day, and anyone is welcome to help improve it. The site itself is in Indonesian.

## About Terratai

Terratai, formerly Komunitas AI Purwokerto, is a place to learn AI together, from beginners to experienced users. We learn to use ChatGPT and other AI tools for work, business, school, and creative projects. You don't need to know how to code, and membership is free.

As a member, you can:

- join community events on topics chosen from members' interests;
- publish your projects and articles on the site;
- see examples of AI for [small businesses](https://terratai.ai.id/use-case/umkm) and [schools](https://terratai.ai.id/use-case/sekolah);
- apply to start a [chapter](https://terratai.ai.id/chapter) in your area.

**[Join at terratai.ai.id](https://terratai.ai.id/masuk)** with a Google account. Schools, businesses, and organizations that want to work with us can use the [partnership form](https://terratai.ai.id/kemitraan).

## Contributing

Contributions are open to everyone, including first-time contributors. You can [open an issue](https://github.com/edorabmadhani/terratai-website/issues/new) to report a problem or suggest a feature, fix text, or send a pull request. Issues and pull requests in English are fine.

[CONTRIBUTING.md](CONTRIBUTING.md) (in Indonesian) covers setup, code rules, and the pull request steps. The main points:

- interface text, comments, and domain names in the code are in Indonesian;
- new behavior needs a test;
- `php artisan test` and `./vendor/bin/pint --test` must pass.

Found a security problem? Please don't open a public issue. Email help@terratai.ai.id instead.

## Site features

- **Public:** home page with a member map, programs, events, use cases, chapters, member projects, blog, member directory, and certificate verification.
- **Members:** Google sign-in, interest survey, free and paid event registration, PDF certificates, project and article submissions, voting, and chapter applications.
- **Organizers:** events and attendance, manual payments, moderation, role-based permissions, competitions, email to members, and an audit log.
- **API and MCP:** panel actions over REST and MCP, with permissions per token. See [docs/API-MCP.md](docs/API-MCP.md) (in Indonesian).

## Run it locally

Built with Laravel 13, Blade, Tailwind CSS 4, and Vite. Local development uses SQLite; the live site runs on MariaDB. You need PHP 8.4 (with GD), Composer, and Node.js.

```bash
git clone https://github.com/edorabmadhani/terratai-website.git
cd terratai-website
./scripts/jalankan-lokal.sh --data-baru
```

The script installs dependencies, fills the database with fictional sample data, prints sign-in links for four sample accounts, and serves the site at http://127.0.0.1:8130. The `--data-baru` flag resets the local database, so leave it out to keep your data.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) (in Indonesian).

## License

The code is released under the [MIT License](LICENSE). The Terratai name and logo are not covered by it. If you use this code for your own community, replace them with your own.
