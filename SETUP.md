# 本地运行与测试

使用 PHP 8.3、PDO MySQL 扩展和独立的 MySQL 测试库。在仓库根目录操作，只使用模拟资料。项目面向本机演示，未针对公网部署做安全加固。

## 1　导入数据

在 MySQL 新建空库 `pantry_demo`，使用有建表权限的本地账号导入一次。已有同名库时请另选新库，并通过 `PANTRY_DB_NAME` 指定。

```sh
mysql -u YOUR_SETUP_USER -p -e "CREATE DATABASE pantry_demo CHARACTER SET utf8mb4"
mysql -u YOUR_SETUP_USER -p pantry_demo < database.sql
```

food_items 记录库存。client_requests 通过 item_id 关联物品，记录数量、联系信息和领取日期。初始有 5 种食品，申请表为空。

## 2　配置与启动

以下命令适用于 Bash 或 Zsh。数据库运行账号需有此库的 SELECT、INSERT 和 UPDATE 权限。输入的密码仅用于当前终端会话。可设置 PANTRY_DB_HOST、PANTRY_DB_PORT 或 PANTRY_DB_SOCKET 来调整连接方式，默认连接 127.0.0.1 的 3306 端口。

```sh
export PANTRY_DB_USER=YOUR_APP_USER
export PANTRY_ADMIN_USER=demo
echo '本地数据库密码'
read -rs PANTRY_DB_PASSWORD
echo '设置非空演示管理员密码'
read -rs PANTRY_ADMIN_PASSWORD
export PANTRY_DB_PASSWORD PANTRY_ADMIN_PASSWORD
php -S 127.0.0.1:8080 -t app
```

打开 [食品列表](http://127.0.0.1:8080/) 或 [库存接口](http://127.0.0.1:8080/inventory_json.php)。用上面设置的演示管理员账号登录。停止服务后执行 `unset PANTRY_DB_PASSWORD PANTRY_ADMIN_PASSWORD`。

## 3　公开版复测

在隔离的 MySQL 5.7 实例上，用 PHP 8.3 CLI 运行页面脚本，模拟请求参数与会话。下表为实测结果，未覆盖浏览器布局和并发请求。

| 操作 | 实测结果 |
| --- | --- |
| 首次读取库存 JSON | Rice 有 20 件 |
| 申请 2 件 Rice，明日领取 | 成功，余量 18 |
| 依次测试 999 件、0 件、过去日期 | 均未受理，余量仍为 18 |
| 携带上次选择的物品 Cookie | 首页出现偏好提示 |
| 登录前、登录后、退出后访问管理页 | 仅登录后能看到测试申请 |

进一步验证建议：在浏览器检查管理页的缓存响应头，在多用户场景中测试并发扣减。当前版本仅供本地演示。
