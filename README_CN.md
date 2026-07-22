# WP 服务报价管理器

一个 WordPress 插件，用于管理服务报价请求，支持安全表单提交、管理工作流和 Webhook 投递。

![WP 服务报价管理器](screenshots/01-demo-full-page.png)

**[English Version](README.md)**

## 功能特性

- **公共报价表单**：基于短代码的表单，支持验证和速率限制
- **管理工作流**：请求管理，支持状态转换（new → contacted → qualified → closed）
- **CSV 导出**：过滤导出，支持公式注入防护
- **Webhook 投递**：签名 Webhook，支持指数退避重试
- **安全特性**：Nonce 验证、输入清理、能力检查

## 截图

### 头部区域
![头部区域](screenshots/02-demo-header.png)

### 功能特性
![功能特性](screenshots/03-demo-features.png)

### 架构图
![架构图](screenshots/04-demo-architecture.png)

### 交互式演示
![交互式演示](screenshots/05-demo-interactive.png)

## 快速开始

### 环境要求

- PHP 8.2 或更高版本
- WordPress 6.8 或更高版本
- Composer

### 安装方式

#### 通过 Composer 安装

```bash
composer install
```

#### 手动安装

1. 下载或克隆此仓库
2. 复制到 `wp-content/plugins/wp-service-quote-manager/`
3. 在插件目录运行 `composer install`
4. 在 WordPress 后台激活插件

### 使用方法

#### 1. 激活插件

插件会自动：
- 创建 `sqm_request` 自定义文章类型
- 创建数据库表用于存储提交令牌和 Webhook 作业
- 为管理员授予 `manage_service_quotes` 能力
- 调度 Webhook 投递工作者（每分钟）

#### 2. 配置服务

进入 **报价管理器 → 设置**，配置可用服务：
- 咨询服务
- 网站开发
- 自动化集成

#### 3. 添加报价表单

在任何页面或文章中添加短代码：

```
[service_quote_form]
```

#### 4. 配置 Webhook（可选）

在设置中启用 Webhook 并提供：
- Webhook URL（仅支持 HTTPS）
- Webhook 密钥（如果为空会自动生成）

## 架构设计

```
┌─────────────────────────────────────────────────────────────┐
│                    WordPress 钩子                           │
└─────────────────────┬───────────────────────────────────────┘
                      │
┌─────────────────────▼───────────────────────────────────────┐
│                    插件容器                                  │
├─────────────────────────────────────────────────────────────┤
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │ 表单         │  │ 管理         │  │ CSV          │      │
│  │ 控制器       │  │ 控制器       │  │ 控制器       │      │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘      │
│         │                 │                 │               │
│  ┌──────▼─────────────────▼─────────────────▼───────┐      │
│  │              请求服务                             │      │
│  │  - 验证  - 状态转换  - Webhook 触发              │      │
│  └──────────────────────┬───────────────────────────┘      │
│                         │                                   │
│  ┌──────────────────────▼───────────────────────────┐      │
│  │              领域模型                              │      │
│  │  - 请求  - 提交令牌  - 投递作业                   │      │
│  └──────────────────────────────────────────────────┘      │
└─────────────────────────────────────────────────────────────┘
                      │
┌─────────────────────▼───────────────────────────────────────┐
│                    Webhook 投递                              │
│  - Webhook 签名器 (HMAC-SHA256)                            │
│  - 投递工作者 (基于定时任务)                                │
│  - 重试逻辑 (1, 5, 30 分钟)                                │
└─────────────────────────────────────────────────────────────┘
```

## 验证命令

### 运行单元测试

```bash
composer test
```

### 运行特定测试套件

```bash
composer test:unit
```

### 检查 PHP 语法

```bash
find src -name "*.php" -exec php -l {} \;
```

### 运行 PHPCS（编码标准）

```bash
./vendor/bin/phpcs --standard=WordPress src/
```

## 文件结构

```
wp-service-quote-manager/
├── src/
│   ├── Admin/
│   │   └── AdminController.php
│   ├── CSV/
│   │   └── CSVExportController.php
│   ├── Domain/
│   │   ├── DeliveryJob.php
│   │   ├── Request.php
│   │   ├── RequestService.php
│   │   ├── RequestValidator.php
│   │   ├── SubmissionToken.php
│   │   └── WebhookPayload.php
│   ├── Form/
│   │   └── QuoteFormController.php
│   ├── Persistence/
│   │   ├── DeliveryRepository.php
│   │   ├── RequestRepository.php
│   │   └── SubmissionTokenRepository.php
│   ├── Webhook/
│   │   ├── DeliveryWorker.php
│   │   └── WebhookSigner.php
│   ├── Container.php
│   └── Plugin.php
├── tests/
│   ├── Unit/
│   │   ├── CSV/
│   │   ├── Domain/
│   │   └── Webhook/
│   └── Integration/
├── docker-compose.yml
├── composer.json
├── phpunit.xml.dist
└── wp-service-quote-manager.php
```

## 状态转换

```
new ──────► contacted ──────► qualified
 │              │                 │
 └──────────────┴─────────────────┴──► closed
```

## Webhook 事件

### quote_request.created

当新的报价请求提交时触发。

**请求头：**
- `Content-Type: application/json`
- `X-SQM-Event: quote_request.created`
- `X-SQM-Delivery: <uuid>`
- `X-SQM-Timestamp: <unix_timestamp>`
- `X-SQM-Signature: sha256=<hmac_hex>`

**请求体：**
```json
{
  "schema_version": "1.0",
  "event": "quote_request.created",
  "delivery_id": "uuid",
  "occurred_at": "ISO8601",
  "request": {
    "reference": "SQM-12345678",
    "name": "张三",
    "email": "zhangsan@example.com",
    "company": "示例公司",
    "service_type": "consultation",
    "budget_range": "under-1000",
    "desired_start_date": "2026-08-01",
    "message": "项目描述...",
    "status": "new"
  }
}
```

## 安全特性

- 所有表单提交使用 nonce 验证
- 输入使用 WordPress 函数清理
- 输出针对相应上下文进行转义
- Webhook URL 验证（HTTPS，无私有 IP）
- 速率限制防止滥用（10 分钟内 5 次提交）
- CSV 导出防止公式注入

## 测试覆盖

- **单元测试**：31 个测试，85 个断言
- **测试覆盖**：核心领域模型和值对象
- **编码标准**：PHPCS 已配置，自定义规则

## 演示

**在线演示：** [WP 服务报价管理器演示](https://8000-664c99bbf3dce4fb.monkeycode-ai.online)

## 许可证

GPL-2.0-or-later

## 作者

szzhoujiarui

## 相关链接

- [English Version](README.md)
- [在线演示](https://8000-664c99bbf3dce4fb.monkeycode-ai.online)
- [Gitee 仓库](https://gitee.com/szzhoujiarui/wp-service-quote-manager)