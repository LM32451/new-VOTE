<?php
declare(strict_types=1);

/*
 * 系統設定
 * 部署到其他環境時，請修改下列資料庫連線資訊與 APP_SALT。
 */

const DB_HOST = 'localhost';
const DB_NAME = 'new_vote';
const DB_USER = 'root';
const DB_PASS = '';

/** IP 雜湊用的鹽值（正式環境請改成一串隨機字元） */
const APP_SALT = 'new-vote-change-this-salt';

/** 應用程式時區 */
const APP_TIMEZONE = 'Asia/Taipei';

/** 免登入投票：同一 IP 對同一投票在 N 小時內最多可投幾票 */
const IP_VOTE_LIMIT       = 3;
const IP_VOTE_LIMIT_HOURS = 24;

/** 登入失敗鎖定：連續失敗幾次、鎖定幾分鐘 */
const LOGIN_MAX_FAILS    = 5;
const LOGIN_LOCK_MINUTES = 15;

/** 訪客識別 Cookie 名稱與效期（天） */
const VOTER_COOKIE      = 'voter_token';
const VOTER_COOKIE_DAYS = 365;

date_default_timezone_set(APP_TIMEZONE);
