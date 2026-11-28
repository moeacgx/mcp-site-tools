# MCP Site Tools

给已经启用 [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) 的站点增加文章和网址的发布、读取与编辑。

网址按 OneNav 主题的自定义类型 `sites` 处理：`url` 是外部链接。普通文章是 WordPress 的 `post`。

## 要求

- WordPress 6.9 或更高，且站点有能力 API
- PHP 7.4 或更高
- 已启用 MCP Adapter

## 安装

把本仓库放到 `wp-content/plugins/mcp-site-tools/`，在后台启用 MCP Site Tools。MCP Adapter 会发现下面这些能力。

## 能力

文章：`mcp-site-tools/create-post`、`mcp-site-tools/get-post`、`mcp-site-tools/update-post`、`mcp-site-tools/find-posts`。

网址：`mcp-site-tools/create-site`、`mcp-site-tools/get-site`、`mcp-site-tools/update-site`、`mcp-site-tools/find-sites`。

通过 Adapter 的 `mcp-adapter-execute-ability` 调用，传入 `ability_name` 和 `parameters`。新建时不传 `status` 会保存为草稿；要公开就传 `publish`。分类必须已经存在，标签可以随内容新建。

## 许可

GNU General Public License v2.0 or later。见 [LICENSE](LICENSE)。
