# 用户指令记忆

本文件记录了用户的指令、偏好和教导，用于在未来的交互中提供参考。

## 格式

### 用户指令条目
用户指令条目应遵循以下格式：

[用户指令摘要]
- Date: [YYYY-MM-DD]
- Context: [提及的场景或时间]
- Instructions:
  - [用户教导或指示的内容，逐行描述]

### 项目知识条目
Agent 在任务执行过程中发现的条目应遵循以下格式：

[项目知识摘要]
- Date: [YYYY-MM-DD]
- Context: Agent 在执行 [具体任务描述] 时发现
- Category: [运维部署|构建方法|测试方法|排错调试|工作流协作|环境配置]
- Instructions:
  - [具体的知识点，逐行描述]

## 去重策略
- 添加新条目前，检查是否存在相似或相同的指令
- 若发现重复，跳过新条目或与已有条目合并
- 合并时，更新上下文或日期信息
- 这有助于避免冗余条目，保持记忆文件整洁

## 条目

[用户指令摘要]
- Date: 2026-07-22
- Context: 用户要求阅读仓库文件，配置开发环境，安装playwright组件
- Instructions:
  - 阅读仓库文件，了解项目结构和依赖
  - 配置开发环境，包括Docker Compose环境（WordPress 6.8, PHP 8.3, MariaDB 10.11, 本地webhook捕获服务）
  - 安装playwright组件，包括全局安装playwright、本地安装playwright依赖、安装浏览器和系统依赖
  - 创建playwright配置文件，设置测试脚本和示例测试用例
  - 安装Docker和docker-compose，配置Docker镜像加速器
  - 创建项目package.json，添加playwright测试脚本

[项目知识摘要]
- Date: 2026-07-22
- Context: Agent 在配置开发环境时发现
- Category: 环境配置
- Instructions:
  - 项目为PHP/WordPress插件，使用Composer进行PSR-4自动加载
  - 开发环境使用Docker Compose，包含WordPress、MariaDB和webhook捕获服务
  - playwright需要安装系统依赖：libxcb-shm0, libX11-xcb1, libXrandr2等，可使用`npx playwright install-deps`安装
  - Docker镜像拉取可能需要配置镜像加速器，编辑/etc/docker/daemon.json
  - playwright配置文件为playwright.config.js，测试目录为tests/e2e
  - 启动Docker服务：`service docker start`
  - 启动开发环境：`docker-compose up -d`（需要Docker服务运行）
  - 运行playwright测试：`npm run test:e2e`