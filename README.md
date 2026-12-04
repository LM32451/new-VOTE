# new-VOTE

輕量化線上投票系統。投票項目可設定為「免登入即可投票」或「會員限定」，由管理員負責投票的建立、修改與上下架。

## 技術

- 後端：PHP 8.x + MariaDB 10.6+（PDO）
- 前端：HTML + CSS，少量原生 JavaScript（不使用框架）

## 角色

| 角色 | 說明 |
|---|---|
| 訪客 | 瀏覽投票、參與免登入投票、註冊 |
| 會員 | 另可參與會員限定投票、查看自己的投票紀錄 |
| 管理員 | 建立 / 修改 / 刪除 / 上下架投票、管理會員 |

## 設計文件

1. [功能描述](docs/01-功能描述.md)
2. [視覺風格描述](docs/02-視覺風格.md)
3. [資料表與欄位規劃](docs/03-資料庫設計.md)（建表 SQL：[database/schema.sql](database/schema.sql)）
4. [User Stories](docs/04-user-stories.md)
