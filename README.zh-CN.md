<p align="center">
  <img src="public/logo-terratai.svg" alt="Terratai 标志" width="96">
</p>

<h1 align="center">Terratai：印度尼西亚 AI 社区</h1>

<p align="center">
  <a href="README.md">Bahasa Indonesia</a> · <a href="README.en.md">English</a> · <strong>简体中文</strong>
</p>

<p align="center">
  印度尼西亚的 AI（人工智能）学习社区，总部位于中爪哇省班尤马斯县普禾加多（Purwokerto, Banyumas），面向全印尼开放。<br>
  <a href="https://terratai.ai.id"><strong>terratai.ai.id</strong></a> ·
  <a href="https://terratai.ai.id/masuk">免费加入</a> ·
  <a href="https://terratai.ai.id/acara">活动</a> ·
  <a href="CONTRIBUTING.md">参与贡献</a>
</p>

本仓库是 Terratai 网站的源代码，包括公开页面、会员门户和管理后台。社区每天都在使用这个网站，欢迎任何人一起改进。网站界面为印尼语。

## 关于 Terratai

Terratai 的前身是 Komunitas AI Purwokerto（普禾加多 AI 社区）。无论是初学者还是有经验的用户，都可以在这里一起学习 AI。我们学习如何把 ChatGPT 和其他 AI 工具用于工作、经营、学习和创作。不需要会编程，会员免费。

成为会员后，你可以：

- 参加社区活动，活动主题来自会员的兴趣；
- 在网站上展示自己的作品和文章；
- 查看 AI 在[小微企业](https://terratai.ai.id/use-case/umkm)和[学校](https://terratai.ai.id/use-case/sekolah)中的应用示例；
- 申请在你所在的地区成立[分会](https://terratai.ai.id/chapter)。

**[前往 terratai.ai.id 加入](https://terratai.ai.id/masuk)**，使用 Google 账号登录即可。希望合作的学校、企业和机构，请填写[合作表单](https://terratai.ai.id/kemitraan)。

## 参与贡献

欢迎所有人参与，包括第一次提交贡献的朋友。你可以[提交 issue](https://github.com/edorabmadhani/terratai-website/issues/new) 报告问题或提出建议，也可以修正文字或发送 pull request。Issue 和 pull request 请尽量使用印尼语或英语。

安装步骤、代码规范和 pull request 流程见 [CONTRIBUTING.md](CONTRIBUTING.md)（印尼语）。要点如下：

- 界面文字、注释和代码中的业务命名使用印尼语；
- 新功能需要附带测试；
- `php artisan test` 和 `./vendor/bin/pint --test` 必须通过。

如果发现安全漏洞，请不要公开提交 issue，请发邮件至 help@terratai.ai.id。

## 网站功能

- **公开页面：** 带会员分布地图的首页、项目、活动、应用案例、分会、会员作品、博客、会员名录和证书验证。
- **会员：** Google 登录、兴趣调查、免费或付费活动报名、PDF 证书、作品和文章投稿、投票、分会申请。
- **管理人员：** 活动与签到、人工确认付款、内容审核、按职位分配的权限、比赛、会员邮件和审计日志。
- **API 与 MCP：** 通过 REST 和 MCP 执行后台操作，每个令牌有独立权限。详见 [docs/API-MCP.md](docs/API-MCP.md)（印尼语）。

## 本地运行

技术栈：Laravel 13、Blade、Tailwind CSS 4 和 Vite。本地开发使用 SQLite，线上网站使用 MariaDB。需要 PHP 8.4（含 GD 扩展）、Composer 和 Node.js。

```bash
git clone https://github.com/edorabmadhani/terratai-website.git
cd terratai-website
./scripts/jalankan-lokal.sh --data-baru
```

脚本会安装依赖、写入虚构的示例数据、输出四个示例账号的登录链接，并在 http://127.0.0.1:8130 启动网站。`--data-baru` 会清空本地数据库；如需保留数据，请去掉该参数。

## 更新日志

见 [CHANGELOG.md](CHANGELOG.md)（印尼语）。

## 许可证

代码采用 [MIT 许可证](LICENSE)。Terratai 的名称和标志不在许可范围内。如果你将本代码用于自己的社区，请换成自己的名称和标志。
