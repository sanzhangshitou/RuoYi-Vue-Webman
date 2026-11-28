# RuoYi-Vue Webman 后端

将 RuoYi-Vue 3.9.2 的 Java 后端迁移为基于 Webman 的 PHP 应用。当前核心业务、权限和常用接口已形成可运行闭环。

完整迁移状态、兼容缺口和上线确认项见 [todo.md](./todo.md)。

## 当前状态

已完成：

- 登录、注销、验证码、注册、解锁屏幕、`getInfo` 和 `getRouters`。
- 用户、角色、部门、菜单、岗位、字典、参数和通知公告。
- 用户角色/岗位、角色菜单/部门、角色用户和动态数据范围。
- 个人资料、修改密码、头像上传、登录日志、操作日志和在线用户。
- 文件上传、下载和资源下载。
- 登录密码错误锁定，以及权限变更后的在线会话刷新。

核心 CRUD 和授权链路已经完成。尚未实现的主要是非核心兼容接口：

- Excel 导入导出。
- 缓存监控和服务监控。
- 代码生成器和 Quartz。
- Swagger/OpenAPI 接口文档。

按当前迁移策略，上述 PHP 实现成本较高或平台差异明显的功能不再迁移。

## 接口审计结果

本次重新对照 Java `system/common` 控制器：

- Java 核心 HTTP 端点：97 个。
- Webman 已覆盖：89 个。
- 未覆盖：8 个，全部属于 Excel 导入/导出。

覆盖范围包括认证、参数、岗位、字典、公告、部门、菜单、角色、用户、个人中心、公共文件接口、登录日志、操作日志和在线用户。

未注册的 8 个接口：

- `POST /system/config/export`
- `POST /system/post/export`
- `POST /system/dict/type/export`
- `POST /system/dict/data/export`
- `POST /system/role/export`
- `POST /system/user/export`
- `POST /system/user/importData`
- `POST /system/user/importTemplate`

这些入口在 PHP 端不计划补齐；如果前端显示对应按钮，需要隐藏或禁用。

## 技术栈

- PHP 8.1+
- Webman 2.x / Workerman
- `webman/database` + Eloquent 风格模型
- `webman/redis`，用于登录侧车、缓存、验证码、登录锁定和 Session
- Monolog
- GD 验证码

## 分层结构

| 目录 | 职责 |
| --- | --- |
| `routes.php` | 全部显式 HTTP 路由声明 |
| `app/controller/{system,common,monitor}` | 按业务模块划分的 HTTP 入口 |
| `app/service/{system,common,monitor}` | 模块业务规则、事务、数据权限和缓存一致性 |
| `app/repository/{system,monitor}` | 模块仓储，使用对应模型查询和写入 |
| `app/model/{system,monitor,common}` | 按模块划分的模型、关联和公共模型基类 |
| `app/entity/{system,monitor}` | 按模块划分的 API/领域输出对象 |
| `app/dto` | 登录、分页和写请求输入对象 |
| `app/constant/TableName.php` | 数据库表名常量 |
| `app/middleware` | 认证、权限、CORS 和操作日志 |
| `config` | Webman 运行、数据库、Redis、会话和日志配置 |

模块职责：

- `system`：认证、用户、角色、部门、菜单、岗位、字典、参数、通知和个人中心。
- `common`：验证码、通用文件上传下载和公共基础模型。
- `monitor`：登录日志、操作日志和在线用户。

约束：

- 不使用注解路由，控制器不声明 HTTP 路径或中间件。
- 功能权限使用控制器方法上的 `#[RequiresPermission]` Attribute 声明。
- 数据查询统一使用模型，不使用 `Db::table`。
- 数据库表名统一引用 `TableName` 常量。
- 业务错误沿 RuoYi 的 `code/msg/data` 协议返回。

## 路由

`config/route.php` 只负责加载根目录的 `routes.php`。当前共声明 100 个 HTTP 路由。

核心路径：

| 路径 | 模块 |
| --- | --- |
| `/login`、`/logout`、`/register` | 认证与注册 |
| `/captchaImage`、`/unlockscreen` | 验证码与解锁 |
| `/getInfo`、`/getRouters` | 当前用户信息与动态菜单 |
| `/system/user/*` | 用户管理 |
| `/system/user/profile/*` | 个人中心 |
| `/system/role/*` | 角色管理 |
| `/system/dept/*` | 部门管理 |
| `/system/menu/*` | 菜单管理 |
| `/system/post/*` | 岗位管理 |
| `/system/dict/*` | 字典管理 |
| `/system/config/*` | 参数管理 |
| `/system/notice/*` | 通知公告 |
| `/common/upload*`、`/common/download*` | 文件管理 |
| `/monitor/logininfor/*` | 登录日志 |
| `/monitor/operlog/*` | 操作日志 |
| `/monitor/online/*` | 在线用户 |

认证接口使用请求头：

```text
Authorization: Bearer <token>
```

功能权限示例：

```php
#[RequiresPermission('system:user:list')]
public function list(Request $request): Response
```

`AuthMiddleware` 会反射当前路由对应的控制器和方法，读取类级、方法级权限注解，在进入控制器前统一验证。多个注解采用 AND 语义；未声明权限注解的路由只要求登录。

## 环境配置

复制环境变量模板：

```powershell
Copy-Item .env.example .env
```

主要配置：

| 变量 | 用途 |
| --- | --- |
| `DB_HOST`、`DB_PORT` | MySQL 地址 |
| `DB_DATABASE`、`DB_USERNAME`、`DB_PASSWORD` | 数据库连接 |
| `REDIS_HOST`、`REDIS_PORT` | Redis 地址 |
| `REDIS_DATABASE`、`REDIS_PASSWORD` | Redis 数据库与密码 |
| `JWT_SECRET` | 令牌签名密钥，生产必须更换 |
| `TOKEN_EXPIRE_MINUTES` | 登录会话时长 |
| `CAPTCHA_TYPE` | `math` 或 `char` |
| `CORS_ALLOWED_ORIGINS` | 允许的前端 Origin，逗号分隔 |
| `UPLOAD_PATH` | 可选上传根目录 |
| `PASSWORD_MAX_RETRY` | 密码错误次数上限 |
| `PASSWORD_LOCK_MINUTES` | 密码锁定分钟数 |

数据库默认使用 RuoYi 的表结构。初始化时导入 Java 项目的：

```text
sql/ry_20260417.sql
```

## 运行

安装依赖：

```powershell
composer install
```

Windows 前台运行：

```powershell
php windows.php
```

Linux 运行：

```bash
php start.php start
```

默认监听 `http://127.0.0.1:8787`。

普通 PHP、路由、服务、仓储和中间件变更后需要加载最新代码。修改监听端口、进程数量、事件循环、Session handler、Composer 依赖或 Redis 连接配置后必须重启服务。

## 代码规范

项目使用 PHP CS Fixer 3.x，配置文件为标准文件名 `.php-cs-fixer.php`。

只检查，不修改文件：

```powershell
composer cs:check
```

自动修复：

```powershell
composer cs:fix
```

规则以 `@PSR12` 为基础，并启用短数组、导入排序、未使用导入清理、PHPDoc 整理、单引号和多行尾逗号。`vendor`、`runtime`、`public/uploads`、依赖缓存和 Webman 生成的 `support/Setup.php` 不参与扫描。

PHP CS Fixer 缓存写入 `.php-cs-fixer.cache`，该文件已被 Git 忽略。CI 最终检查建议使用项目最低支持的 PHP 8.1 运行，避免开发机 PHP 版本较高时出现运行时版本提示。

## 兼容性差异

- 运行环境必须启用 PHP `redis` 扩展并可连接 `.env` 中配置的 Redis。
- 通用上传返回相对 `/uploads/...` 地址；Java 返回基于服务地址的绝对 URL。
- Java 历史文件路径 `/profile/...` 不会自动映射到 `/uploads/...`，旧头像和历史附件需要同步文件或增加路径映射。
- 通用下载暂不处理 Java 的 `delete=true`，避免响应文件流结束前删除文件。
- 登录和操作日志采用同步尽力写入，尚未异步落库。
- 验证码使用 PHP GD，外观不保证与 Java Kaptcha 完全一致。
- XSS 请求过滤、防盗链、防重复提交和接口限流尚未迁移。

## 会话与缓存

业务状态和框架缓存均使用 Redis：

| 数据 | Redis Key | 过期策略 |
| --- | --- | --- |
| JWT 登录侧车 | `login_tokens:{jti}` | 按令牌时长过期，到期前 20 分钟滑动续期 |
| 验证码 | `captcha_codes:{uuid}` | 按验证码配置过期，验证时消费 |
| 密码错误次数 | `pwd_err_cnt:{username}` | 每次失败重置锁定窗口 |
| 参数配置 | `sys_config:{configKey}` | 无 TTL，按参数变更精确失效 |
| 数据字典 | `sys_dict:{dictType}` | 无 TTL，按字典变更精确失效 |
| Webman Session | `redis_session_{id}` | 与 `config/session.php` 的生命周期一致 |

登录认证以 JWT 和 `login_tokens` 侧车为准，Webman Session 使用独立的 Redis handler。在线用户和权限刷新通过 Redis `SCAN` 遍历，不使用阻塞式 `KEYS`。`support\Cache` 默认 store 也已切换到 Redis。

多实例部署必须共享 MySQL、Redis 和上传文件存储，并确认负载均衡不依赖本地 Session。

## 文件上传

默认上传目录：

```text
public/uploads
```

服务端会生成随机文件名，校验扩展名、大小和头像图片内容。公开文件通过 `/uploads/...` 访问。若业务文件需要鉴权、私有存储或对象存储，应替换 `FileStorageService` 的存储与下载实现。

## 验证状态

已执行：

- 全部 PHP 业务、配置和支持文件语法检查。
- `php webman route:list`。
- 全部控制器实例化。
- 模型表名、主键、字段白名单和 PHPDoc 一致性检查。
- 部门树、菜单树、数据范围 SQL、登录锁定和头像存储删除检查。
- 真实 Redis：Ping、字符串/JSON、TTL、SCAN、删除、原子计数和默认 Cache。
- 真实 Redis：JWT 侧车、验证码一次性校验、登录失败计数、参数/字典缓存和 Redis Session。
- 真实 MySQL：参数读取和字典数据读取。
- `composer cs:check`，0 个文件需要修复。

未执行：

- 完整 HTTP 登录和写操作 CRUD 集成测试。
- 数据权限多角色组合验证。
- 多 worker、反向代理、HTTPS 和浏览器跨域验证。
- Excel 导入导出和代码生成/定时任务验证。

生产上线前请先完成 [todo.md](./todo.md) 中的数据库、密钥、CORS、上传和数据权限确认。
